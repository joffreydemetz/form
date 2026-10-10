<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\FormRow;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Text;
use JDZ\Form\FormButton;
use JDZ\Form\FormData;
use JDZ\Form\FormRow\Inputgroup;
use JDZ\Renderer\Span;

class InputgroupRowTest extends TestCase
{
    public function testPartsAreKeyedByExplicitUidThenNameThenObjectHash(): void
    {
        $amount = $this->textField('amount');
        $go = new FormButton('go');
        $euro = new Span('EUR');
        $cta = new FormButton('cta');
        $row = new Inputgroup('price');

        $row->addPart($amount)->addPart($go)->addPart($euro)->addPart($cta, 'submit');

        $this->assertSame(['amount', 'go', spl_object_hash($euro), 'submit'], array_keys($row->parts));
        $this->assertSame($euro, $row->getPart(spl_object_hash($euro)));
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

    private function textField(string $name): Text
    {
        $field = new Text($name);
        $field->uid = 'f-' . $name;
        return $field;
    }
}
