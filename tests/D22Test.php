<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use JDZ\Form\Field;
use JDZ\Form\Field\Date;
use JDZ\Form\Field\Datetime;
use JDZ\Form\Field\Month;
use JDZ\Form\Field\Select;
use JDZ\Form\Field\Text;
use JDZ\Form\Field\Textarea;
use JDZ\Form\Field\Time;
use JDZ\Form\Field\Url;
use JDZ\Form\Field\Week;
use JDZ\Form\Field\Year;
use JDZ\Form\Filter\StringFilter;
use JDZ\Form\Form;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\FormRow;
use JDZ\Form\Rule\CallbackRule;
use JDZ\Form\SelectFieldOption;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D22 (answered 2026-10-10: all seven fixed as proposed).
 */
class D22Test extends TestCase
{
    // -- 1. fieldset positions honoured, each fieldset built once ---------------

    public function testPositionedFieldsetsComeFirstInTheirOrder(): void
    {
        $form = new Form('f');
        foreach (['main', 'extra', 'billing', 'notes'] as $name) {
            $form->makeFormFieldset($name)->addFormRow($this->textRow($name . '_row'));
        }
        $form->getFieldset('notes')->setPosition(1);
        $form->getFieldset('billing')->setPosition(2);

        $this->assertSame(['notes', 'billing', 'main', 'extra'], array_keys($form->toData()['fieldsets']));
    }

    public function testEachFieldsetIsBuiltOnce(): void
    {
        $form = new Form('f');
        $calls = 0;
        $fieldset = new class ('main', $calls) extends \JDZ\Form\FormFieldset {
            public function __construct(string $name, private int &$calls)
            {
                parent::__construct($name);
            }

            public function toData(): array
            {
                $this->calls++;
                return parent::toData();
            }
        };
        $form->addFieldset($fieldset);

        $form->toData();

        $this->assertSame(1, $calls);
    }

    // -- 2. textarea maxlength enforced server side -------------------------------

    public function testATextareaIsCutToItsMaxlength(): void
    {
        $field = (new Textarea('body'))->setMaxlength(5);
        $data = new FormData(['body' => 'abcdefgh']);
        $field->setValue('abcdefgh');

        $this->assertTrue($field->validate($data));
        $this->assertSame('abcde', $data->get('body'));
        $this->assertSame('abcde', $field->getValue());
    }

    public function testATextareaWithoutMaxlengthIsLeftWhole(): void
    {
        $field = new Textarea('body');
        $data = new FormData(['body' => str_repeat('x', 5000)]);
        $field->setValue(str_repeat('x', 5000));

        $field->validate($data);

        $this->assertSame(5000, strlen($data->get('body')));
    }

    // -- 3. csrf / captcha / prefix in Form::toData() -----------------------------

    public function testTheFormDataCarriesCsrfCaptchaAndPrefix(): void
    {
        $form = (new Form('f'))->withCsrf()->withCaptcha()->setPrefix('jform');

        $data = $form->toData();

        $this->assertTrue($data['csrf']);
        $this->assertTrue($data['captcha']);
        $this->assertSame('jform', $data['prefix']);
    }

    public function testTheirDefaultsAreInTheFormDataToo(): void
    {
        $data = (new Form('f'))->toData();

        $this->assertSame([false, false, ''], [$data['csrf'], $data['captcha'], $data['prefix']]);
    }

    // -- 4. onPrepare() keeps withStatic() ----------------------------------------

    public function testOnPrepareKeepsARowMadeStatic(): void
    {
        $row = $this->textRow('name')->withStatic();

        $row->onPrepare();

        $this->assertTrue($row->isStatic());
    }

    public function testOnPrepareStillMakesADisabledRowStatic(): void
    {
        $row = $this->textRow('name')->withDisabled();

        $row->onPrepare();

        $this->assertTrue($row->isStatic());
        $this->assertFalse($this->textRow('other')->isStatic());
    }

    // -- 5. Url and Time validate their format -----------------------------------

    public static function urls(): array
    {
        return [
            'https' => ['https://example.com/a?b=c#d', true],
            'http' => ['http://example.com', true],
            'a relative path' => ['/contact', true],
            'a query' => ['?page=2', true],
            'an anchor' => ['#tarifs', true],
            'a space' => ['http://pas une url', false],
            'no host' => ['http://', false],
            'javascript' => ['javascript:alert(1)', false],
            'ftp' => ['ftp://example.com/f', false],
        ];
    }

    #[DataProvider('urls')]
    public function testAUrlIsValidatedAsOne(string $value, bool $valid): void
    {
        $field = new Url('site');
        $field->setValue($value);

        $this->assertSame($valid, $field->validate(new FormData(['site' => $value])));

        if (!$valid) {
            $this->assertSame(FormError::INVALID_URL, $field->errors[0]->code);
        }
    }

    public function testAPostedBareDomainBecomesAValidUrl(): void
    {
        $field = new Url('site');
        $data = new FormData(['site' => 'example.com']);

        $field->filter($data);

        $this->assertTrue($field->validate($data));
        $this->assertSame('http://example.com', $data->get('site'));
    }

    public static function times(): array
    {
        return [
            'a time' => ['09:30', true],
            'with seconds' => ['09:30:00', true],
            'words' => ['midi', false],
            'out of range' => ['25:00', false],
        ];
    }

    #[DataProvider('times')]
    public function testATimeIsValidatedAsOne(string $value, bool $valid): void
    {
        $field = new Time('opens');
        // a value set straight on the data, as a consumer bypassing filter() would
        self::putRaw($field, $value);

        $this->assertSame($valid, $field->validate(new FormData(['opens' => $value])));
    }

    // -- 6. the date patterns are anchored, on the stored format ------------------

    public static function storedDates(): array
    {
        return [
            'date' => [static fn() => new Date('d'), '2024-06-15', true],
            'date with a tail' => [static fn() => new Date('d'), '2024-06-15xyz', false],
            'date with a head' => [static fn() => new Date('d'), 'x2024-06-15', false],
            'datetime' => [static fn() => new Datetime('d'), '2024-06-15 10:30:00', true],
            'datetime with a tail' => [static fn() => new Datetime('d'), '2024-06-15 10:30:00!', false],
            'month, stored as its first day' => [static fn() => new Month('d'), '2024-06-01', true],
            // the week's own pattern ([0-9]{4}-W[0-9]{2}) never matched its stored date
            'week, stored as its monday' => [static fn() => new Week('d'), '2024-06-03', true],
            'year' => [static fn() => new Year('d'), '2024', true],
            'year with a tail' => [static fn() => new Year('d'), '2024a', false],
        ];
    }

    #[DataProvider('storedDates')]
    public function testADateIsValidatedOnItsStoredFormatAnchored(\Closure $make, string $value, bool $valid): void
    {
        $field = $make();
        self::putRaw($field, $value);

        $this->assertSame($valid, $field->validate(new FormData(['d' => $value])));
    }

    // -- 7. a clone is an independent deep copy ----------------------------------

    public function testACloneKeepsTheFieldAndOwnsItsFiltersAndRules(): void
    {
        $original = (new Date('d'))->setPlaceholder('jj/mm/aaaa')->setValue('2024-06-15');
        $original->setFilters([new StringFilter(['emptyString' => 'none'])]);
        $original->addRule((new CallbackRule('nope'))->setCallback(static fn() => null));

        $copy = clone $original;

        $this->assertSame('2024-06-15', $copy->getValue());
        $this->assertSame('jj/mm/aaaa', $copy->placeholder);
        $this->assertSame($original->pattern, $copy->pattern);

        $copy->getFilter('string')->config->set('emptyString', 'changed');
        $this->assertSame('none', $original->getFilter('string')->config->get('emptyString'));
        $this->assertNotSame($original->rules['condition'], $copy->rules['condition']);
    }

    public function testACloneOfASelectKeepsItsOwnOptions(): void
    {
        $original = new Select('s');
        $original->addOption(new SelectFieldOption('1', 'One'));

        $copy = clone $original;
        $copy->options[0]->setText('Changed');

        $this->assertCount(1, $copy->options);
        $this->assertSame('One', $original->options[0]->text);
    }

    public function testACloneOfATextareaKeepsItsSettings(): void
    {
        $original = (new Textarea('body'))->setMaxlength(200)->setRows(5)->setPlaceholder('Votre message');
        $original->setValue('Bonjour');

        $copy = clone $original;

        $this->assertSame([200, 5, 'Votre message', 'Bonjour'], [$copy->maxlength, $copy->rows, $copy->placeholder, $copy->getValue()]);
    }

    private function textRow(string $name): FormRow
    {
        return (new FormRow($name))->setField(new Text($name));
    }

    /** Sets the value as it is, without the field's own conversion. */
    private static function putRaw(Field $field, mixed $value): void
    {
        (fn() => $this->value = $value)->bindTo($field, Field::class)();
    }
}
