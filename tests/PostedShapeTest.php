<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use JDZ\Form\Contract\FormRowInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\Field;
use JDZ\Form\Field\Color;
use JDZ\Form\Field\Date;
use JDZ\Form\Field\Datetime;
use JDZ\Form\Field\Email;
use JDZ\Form\Field\Hidden;
use JDZ\Form\Field\Month;
use JDZ\Form\Field\Number;
use JDZ\Form\Field\Password;
use JDZ\Form\Field\Select;
use JDZ\Form\Field\Tel;
use JDZ\Form\Field\Text;
use JDZ\Form\Field\Textarea;
use JDZ\Form\Field\Time;
use JDZ\Form\Field\Url;
use JDZ\Form\Field\Week;
use JDZ\Form\Field\Year;
use JDZ\Form\Field\Checkbox;
use JDZ\Form\Filter\ArrayFilter;
use JDZ\Form\Form;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\FormRow;
use JDZ\Form\FormRow\Boolean;
use JDZ\Form\FormRow\Checkboxes;
use JDZ\Form\Rule\DateGtRule;
use JDZ\Form\Rule\EmailRule;
use JDZ\Form\Rule\PatternRule;
use JDZ\Form\Rule\UrlRule;
use JDZ\Form\SelectFieldOption;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A visitor chooses the shape of what is posted: `email[]=x` for the field "email"
 * must be no value, not an error page.
 */
final class PostedShapeTest extends TestCase
{
    /** @return iterable<string, array{\Closure(): (Field|FormRowInterface)}> */
    public static function singleValues(): iterable
    {
        yield 'text' => [static fn() => new Text('x')];
        yield 'hidden' => [static fn() => new Hidden('x')];
        yield 'textarea' => [static fn() => new Textarea('x')];
        yield 'email' => [static fn() => new Email('x')];
        yield 'url' => [static fn() => new Url('x')];
        yield 'tel' => [static fn() => new Tel('x')];
        yield 'color' => [static fn() => new Color('x')];
        yield 'date' => [static fn() => new Date('x')];
        yield 'datetime' => [static fn() => new Datetime('x')];
        yield 'month' => [static fn() => new Month('x')];
        yield 'week' => [static fn() => new Week('x')];
        yield 'year' => [static fn() => new Year('x')];
        yield 'time' => [static fn() => new Time('x')];
        yield 'number' => [static fn() => new Number('x')];
        yield 'decimal' => [static fn() => (new Number('x'))->withDecimal()];
        yield 'password' => [static fn() => (new Password('x'))->setPw([])];
        yield 'select' => [static fn() => (new Select('x'))->addOption(new SelectFieldOption('1', 'One'))];
        yield 'boolean' => [static fn() => new Boolean('x')];
    }

    #[DataProvider('singleValues')]
    public function testAListPostedForASingleValueIsNoValue(\Closure $make): void
    {
        foreach ([['a@b.fr'], ['1', '2'], [['1']], []] as $posted) {
            $form = $this->form($make(), $posted);
            $form->toData();

            $this->assertTrue($form->submit());
            $this->assertContains($form->getData()->get('x'), ['', null]);
        }
    }

    #[DataProvider('singleValues')]
    public function testItFailsARequiredField(\Closure $make): void
    {
        $row = $make();
        if ($row instanceof FormRowInterface) {
            $row->withRequired();
        } else {
            $row = (new FormRow('x'))->setField($row)->withRequired();
        }

        $form = $this->form($row, ['1']);

        $this->assertFalse($form->submit());
        $this->assertSame(FormError::REQUIRED, $form->getErrors()[0]->code);
    }

    #[DataProvider('singleValues')]
    public function testItIsDroppedWithoutAFillToo(\Closure $make): void
    {
        $field = $make();
        if (!$field instanceof Field) {
            $this->assertInstanceOf(Boolean::class, $field);
            return;
        }

        $data = new FormData(['x' => ['a@b.fr']]);
        $field->filter($data);

        $this->assertTrue($field->validate($data));
        $this->assertContains($data->get('x'), ['', null]);
    }

    public function testAFieldPostedAsAListKeepsIt(): void
    {
        $onField = $this->form((new Text('x'))->withArrayName(), ['a', ' b ']);
        $onRow = $this->form((new FormRow('x'))->setField(new Text('x'))->withArrayName(), ['a', ' b ']);

        foreach ([$onField, $onRow] as $form) {
            $this->assertTrue($form->submit());
            $this->assertSame(['a', 'b'], $form->getData()->get('x'));
        }
    }

    public function testAListNeverHoldsAnotherOne(): void
    {
        $select = (new Select('x'))->withMultiple()->addOption(new SelectFieldOption('1', 'One'));
        $boxes = (new Checkboxes('x'))->setList([(new Checkbox('x'))->setCheckboxValue('1')]);

        foreach ([(new Text('x'))->withArrayName(), $select, $boxes] as $field) {
            $form = $this->form($field, ['1', ['2']]);
            $form->toData();

            $this->assertTrue($form->submit());
            $this->assertSame(['1'], $form->getData()->get('x'));
        }
    }

    public function testEachMemberOfAListIsChecked(): void
    {
        $lists = [
            [new Email('x'), ['a@b.fr', 'c@d.fr'], ['a@b.fr', 'nope']],
            [new Url('x'), ['https://a.fr', '/b'], ['https://a.fr', 'http:///x']],
            [new Tel('x'), ['0102030405'], ['0102030405', '12']],
        ];

        foreach ($lists as [$field, $good, $bad]) {
            $field->withArrayName();
            $this->assertTrue($this->form(clone $field, $good)->submit(), $field->type);
            $this->assertFalse($this->form(clone $field, $bad)->submit(), $field->type);
        }
    }

    public function testTheListOfAnArrayFilterIsRenderedBackAsText(): void
    {
        $field = (new Text('x'))->setFilters([new ArrayFilter()]);
        $form = $this->form($field, 'a, b');
        $form->submit();

        $this->assertSame(['a', 'b'], $form->getData()->get('x'));
        $this->assertSame('a,b', $field->toData()['attrs']['value']);
        $this->assertSame('a, b', $field->toStatic());

        // submitted again as it is
        $form->submit();
        $this->assertSame(['a', 'b'], $form->getData()->get('x'));
    }

    public function testANumberFromTheDatabaseIsReadAsItsText(): void
    {
        $form = $this->form(new Year('x'), 2024);

        $this->assertTrue($form->submit());
        $this->assertSame('2024', $form->getData()->get('x'));

        $this->assertSame('2024', (new Year('x'))->setValue(2024)->getValue());

        foreach ([12, 1.5, true] as $value) {
            $this->assertSame('', (new Color('x'))->setValue($value)->getValue());
            $this->assertSame('', (new Date('x'))->setValue($value)->getValue());
        }
    }

    public function testARuleRefusesWhatHoldsNoText(): void
    {
        $field = (new Text('x'))->setValue('a');

        foreach ([new EmailRule(), new UrlRule(), (new PatternRule())->setPattern('.*')] as $rule) {
            foreach ([[], ['x' => [['a']]]] as $data) {
                try {
                    $rule->execute($field, new FormData($data));
                    $this->fail($rule->name . ' passed');
                } catch (InvalidException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }

    public function testADateIsNotComparedWithAList(): void
    {
        $field = (new Text('x'))->setValue('2024-01-01');

        foreach ([['2030-01-01'], true] as $other) {
            (new DateGtRule())->setCompareTo('y')->execute($field, new FormData(['x' => '2024-01-01', 'y' => $other]));
            $this->addToAssertionCount(1);
        }
    }

    private function form(Field|FormRowInterface $field, mixed $posted): Form
    {
        $form = new Form('f');
        $form->makeFormFieldset('main');
        $form->addFormRow($field instanceof Field ? (new FormRow('x'))->setField($field) : $field);

        $data = new FormData(['x' => $posted]);
        $form->setData($data);
        $form->getFormRow('x')->onFillValues($data);

        return $form;
    }
}
