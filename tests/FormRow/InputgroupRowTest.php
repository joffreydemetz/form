<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\FormRow;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Text;
use JDZ\Form\Filter\IntFilter;
use JDZ\Form\Form;
use JDZ\Form\FormButton;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\FormRow\Inputgroup;
use JDZ\Form\FormValidationError;
use JDZ\Form\Rule\PatternRule;
use JDZ\Renderer\Span;

class InputgroupRowTest extends TestCase
{
    public function testPartsAreKeyedByExplicitUidThenNameThenObjectId(): void
    {
        $amount = $this->textField('amount');
        $go = new FormButton('go');
        $euro = new Span('EUR');
        $cta = new FormButton('cta');
        $row = new Inputgroup('price');

        $row->addPart($amount)->addPart($go)->addPart($euro)->addPart($cta, 'submit');

        // PHP 8.6 deprecates spl_object_hash(): a nameless part is keyed by its object id
        $this->assertSame(['amount', 'go', 'part-' . spl_object_id($euro), 'submit'], array_keys($row->parts));
        $this->assertSame($euro, $row->getPart('part-' . spl_object_id($euro)));
        $this->assertSame($cta, $row->getPart('submit'));
        $this->assertFalse($row->hasPart('cta'));
    }

    public function testAddingAPartUnderAnExistingUidReplacesItInPlace(): void
    {
        $replacement = $this->textField('amount');
        $row = new Inputgroup('price');
        $row->addPart($this->textField('amount'))->addPart(new Span('EUR'), 'unit');

        $row->addPart($replacement);

        $this->assertSame(['amount', 'unit'], array_keys($row->parts));
        $this->assertSame($replacement, $row->getPart('amount'));
    }

    public function testGetPartThrowsForAnUnknownUid(): void
    {
        $row = new Inputgroup('price');
        $row->addPart($this->textField('amount'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Part not found');

        $row->getPart('currency');
    }

    public function testOnFillValuesFillsEachFieldPartFromItsOwnName(): void
    {
        $row = new Inputgroup('price');
        $row->addPart($this->textField('amount'))
            ->addPart(new Span('per'))
            ->addPart($this->textField('unit'));

        $row->onFillValues(new FormData(['price' => 'ignored', 'amount' => '12', 'unit' => 'kg']));
        $parts = $row->toData()['parts'];

        $this->assertSame('12', $parts[0]['attrs']['value']);
        $this->assertSame(['renderer' => 'span', 'attrs' => [], 'text' => 'per'], $parts[1]);
        $this->assertSame('kg', $parts[2]['attrs']['value']);
    }

    public function testToData(): void
    {
        $row = new Inputgroup('price');
        $row->addPart(new Span('EUR'))
            ->addPart($this->textField('amount'))
            ->setPrefix('order')
            ->setLabelText('Price')
            ->withRequired();

        $expected = [
            'renderer' => 'inputgroup',
            'attrs' => ['class' => 'form-field field-group required', 'data-id' => 'price'],
            'name' => 'price',
            'required' => true,
            'label' => 'Price',
            'field' => null,
            'prefix' => 'order',
            'parts' => [
                ['renderer' => 'span', 'attrs' => [], 'text' => 'EUR'],
                [
                    'renderer' => 'input',
                    'attrs' => [
                        'id' => 'f-amount',
                        'name' => 'order[amount]',
                        'required' => 'true',
                        'type' => 'text',
                        'value' => '',
                        'maxlength' => 250,
                    ],
                    'name' => 'amount',
                ],
            ],
        ];

        $this->assertSame($expected, $row->toData());
        // rendering mutates the style list: a second render must be identical
        $this->assertSame($expected, $row->toData());
    }

    #[DataProvider('rowSettings')]
    public function testRowPrefixAndRequiredReachTheFieldParts(string $prefix, bool $required, string $name, ?string $requiredAttr): void
    {
        $row = new Inputgroup('price');
        $row->addPart($this->textField('amount'))->addPart(new Span('EUR'));
        $row->setPrefix($prefix)->withRequired($required);

        [$amount, $euro] = $row->toData()['parts'];

        $this->assertSame($name, $amount['attrs']['name']);
        $this->assertSame($requiredAttr, $amount['attrs']['required'] ?? null);
        $this->assertSame(['renderer' => 'span', 'attrs' => [], 'text' => 'EUR'], $euro);
    }

    public static function rowSettings(): array
    {
        return [
            'neither' => ['', false, 'amount', null],
            'prefix' => ['order', false, 'order[amount]', null],
            'required' => ['', true, 'amount', 'true'],
            'both' => ['order', true, 'order[amount]', 'true'],
        ];
    }

    // ---- fill / filter / validate of the field parts (D21) ----

    #[DataProvider('defaultCases')]
    public function testOnFillValuesAppliesEachPartDefaultLikeAPlainField(array $submitted, string $currency, array $stored): void
    {
        $unit = $this->textField('currency');
        $unit->setDefault('EUR');
        $row = new Inputgroup('price');
        $row->addPart($this->textField('amount'))->addPart(new Span('in'))->addPart($unit);
        $data = new FormData($submitted);

        $row->onFillValues($data);

        $this->assertSame($currency, $unit->getValue());
        $this->assertSame($stored, $data->all());
        $this->assertSame($currency, $row->toData()['parts'][2]['attrs']['value']);
    }

    public static function defaultCases(): array
    {
        return [
            'missing key takes the default' => [['amount' => '12'], 'EUR', ['amount' => '12', 'currency' => 'EUR']],
            'submitted value wins' => [['amount' => '12', 'currency' => 'USD'], 'USD', ['amount' => '12', 'currency' => 'USD']],
            'submitted empty string wins' => [['amount' => '12', 'currency' => ''], '', ['amount' => '12', 'currency' => '']],
        ];
    }

    public function testFilterRunsTheFiltersOfEachFieldPart(): void
    {
        $amount = $this->textField('amount');
        $amount->addFilter(new IntFilter());
        $unit = $this->textField('unit');
        $row = new Inputgroup('price');
        $row->addPart($amount)->addPart($unit);
        $data = new FormData(['amount' => ' 12abc ', 'unit' => '  kg  ']);

        $row->filter($data);

        $this->assertSame(['amount' => 12, 'unit' => 'kg'], $data->all());
        $this->assertSame(12, $amount->getValue());
        $this->assertSame('kg', $unit->getValue());
    }

    #[DataProvider('bubblingSteps')]
    public function testRowPrefixAndRequiredReachTheFieldPartsBeforeFilterAndValidate(string $step): void
    {
        $amount = $this->textField('amount');
        $row = new Inputgroup('price');
        $row->addPart($amount)->addPart(new Span('EUR'));
        $row->setPrefix('order')->withRequired();

        $row->$step(new FormData(['amount' => '12']));

        $this->assertSame('order', $amount->prefix);
        $this->assertTrue($amount->required);
    }

    public static function bubblingSteps(): array
    {
        return [
            'filter' => ['filter'],
            'validate' => ['validate'],
        ];
    }

    public function testValidateRunsTheRulesOfEachFieldPart(): void
    {
        $amount = $this->textField('amount');
        $amount->addRule((new PatternRule('Digits only'))->setPattern('^\d+$'));
        $row = new Inputgroup('price');
        $row->setLabelText('Price');
        $row->addPart($amount)->addPart($this->textField('unit'));
        $data = new FormData(['amount' => 'abc', 'unit' => 'kg']);
        $row->onFillValues($data);

        $this->assertFalse($row->validate($data));
        $this->assertSame([[FormError::PATTERN_MISMATCH, '<strong>Price</strong>: Digits only']], $this->errorSummary($row));
    }

    #[DataProvider('requiredFailures')]
    public function testAnEmptyRequiredPartFailsWithTheLabelledRequiredError(bool $rowRequired, bool $streetRequired, string $labelText, string $message): void
    {
        $street = $this->textField('street');
        $street->withRequired($streetRequired);
        $row = new Inputgroup('address');
        $row->setLabelText($labelText)->withRequired($rowRequired);
        $row->addPart($this->textField('number'))->addPart($street);
        $data = new FormData(['number' => '12', 'street' => '']);
        $row->onFillValues($data);

        $this->assertFalse($row->validate($data));
        $this->assertSame([[FormError::REQUIRED, $message]], $this->errorSummary($row));
    }

    public static function requiredFailures(): array
    {
        return [
            'required row bubbles to the parts' => [true, false, 'Address', '<strong>Address</strong>: This field is required'],
            'a part required on its own' => [false, true, 'Address', '<strong>Address</strong>: This field is required'],
            'no label, no prefix' => [true, false, '', 'This field is required'],
        ];
    }

    public function testEveryFailingPartReportsItsOwnError(): void
    {
        $row = new Inputgroup('address');
        $row->setLabelText('Address')->withRequired();
        $row->addPart($this->textField('number'))->addPart(new Span('-'))->addPart($this->textField('street'));
        $data = new FormData(['number' => '', 'street' => '']);
        $row->onFillValues($data);

        $this->assertFalse($row->validate($data));
        $this->assertSame([
            [FormError::REQUIRED, '<strong>Address</strong>: This field is required'],
            [FormError::REQUIRED, '<strong>Address</strong>: This field is required'],
        ], $this->errorSummary($row));
    }

    public function testAPartErrorGivenAsAPlainStringIsLabelledToo(): void
    {
        $code = new class ('code') extends Text {
            public function validate(FormData $data): bool
            {
                $this->errors = ['Unknown code'];
                return false;
            }
        };
        $row = new Inputgroup('voucher');
        $row->setLabelText('Voucher')->addPart($code);

        $this->assertFalse($row->validate(new FormData(['code' => 'X'])));
        $this->assertSame(['<strong>Voucher</strong>: Unknown code'], $row->getErrors());
    }

    public function testADisabledPartIsErasedFromTheDataAndSkipped(): void
    {
        $street = $this->textField('street');
        $street->withDisabled();
        $street->addRule((new PatternRule('Digits only'))->setPattern('^\d+$'));
        $row = new Inputgroup('address');
        $row->setLabelText('Address')->withRequired();
        $row->addPart($this->textField('number'))->addPart($street);
        $data = new FormData(['number' => ' 12 ', 'street' => 'Main st']);
        $row->onFillValues($data);

        $row->filter($data);

        $this->assertSame(['number' => '12'], $data->all());

        $data->set('street', 'Main st');

        $this->assertTrue($row->validate($data));
        $this->assertSame([], $row->getErrors());
        $this->assertSame(['number' => '12'], $data->all());
    }

    public function testSpansAndButtonsAreIgnoredByFilterAndValidate(): void
    {
        $row = new Inputgroup('price');
        $row->setLabelText('Price')->withRequired();
        $row->addPart(new Span('per'))->addPart($this->textField('amount'))->addPart(new FormButton('go'));
        $data = new FormData(['amount' => ' 5 ']);

        $row->filter($data);

        $this->assertSame(['amount' => '5'], $data->all());
        $this->assertTrue($row->validate($data));
        $this->assertSame([], $row->getErrors());
    }

    public function testAValidGroupPassesWithoutErrors(): void
    {
        $row = new Inputgroup('address');
        $row->setLabelText('Address')->withRequired();
        $row->addPart($this->textField('number'))->addPart($this->textField('street'));
        $data = new FormData(['number' => '12', 'street' => 'Main st']);
        $row->onFillValues($data);

        $this->assertTrue($row->validate($data));
        $this->assertSame([], $row->getErrors());
    }

    public function testEachValidationStartsClean(): void
    {
        $row = new Inputgroup('address');
        $row->setLabelText('Address')->withRequired();
        $row->addPart($this->textField('number'))->addPart($this->textField('street'));
        $data = new FormData(['number' => '12', 'street' => '']);
        $row->onFillValues($data);

        $this->assertFalse($row->validate($data));
        $this->assertCount(1, $row->getErrors());

        $data->set('street', 'Main st');
        $row->filter($data);
        $this->assertTrue($row->validate($data), 'a fixed value passes');
        $this->assertSame([], $row->getErrors());

        $data->set('street', '');
        $row->filter($data);
        $this->assertFalse($row->validate($data));
        $this->assertCount(1, $row->getErrors(), 'one error, not the sum of every validation');
    }

    public function testFormSubmitFillsFiltersAndValidatesTheGroupParts(): void
    {
        $country = $this->textField('country');
        $country->setDefault('FR');
        $row = new Inputgroup('address');
        $row->setLabelText('Address')->withRequired();
        $row->addPart($this->textField('number'))
            ->addPart($this->textField('street'))
            ->addPart(new Span('/'))
            ->addPart($country);
        $form = new Form('order');
        $form->makeFormFieldset('main');
        $form->addFormRow($row);

        // init() fills the raw "   ", which is not empty for the required rule
        $form->init(new FormData(['number' => ' 12 ', 'street' => '   ']));

        $this->assertFalse($form->submit());
        $this->assertSame(['number' => '12', 'street' => '', 'country' => 'FR'], $form->getData()->all());
        $this->assertSame(
            [[FormError::REQUIRED, '<strong>Address</strong>: This field is required']],
            array_map(static fn(FormValidationError $error): array => [$error->code, $error->message], $form->getErrors()),
        );

        $form->getData()->set('street', ' Main st ');

        $this->assertTrue($form->submit());
        $this->assertSame([], $form->getErrors());
        $this->assertSame(['number' => '12', 'street' => 'Main st', 'country' => 'FR'], $form->getData()->all());
    }

    private function errorSummary(Inputgroup $row): array
    {
        $this->assertContainsOnlyInstancesOf(FormValidationError::class, $row->getErrors());

        return array_map(
            static fn(FormValidationError $error): array => [$error->code, $error->message],
            $row->getErrors(),
        );
    }

    private function textField(string $name): Text
    {
        $field = new Text($name);
        $field->uid = 'f-' . $name;
        return $field;
    }
}
