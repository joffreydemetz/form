<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use JDZ\Form\Field\Number;
use JDZ\Form\FormData;

class NumberFieldTest extends TestCase
{
    public function testSetValue(): void
    {
        $field = new Number('age');
        $field->init();
        $field->setValue('25');
        $this->assertSame(25, $field->value);
    }

    public function testUnsignedConvertsNegative(): void
    {
        $field = new Number('age');
        $field->init();
        $field->setValue('-5');
        $this->assertSame(5, $field->value);
    }

    public function testSignedAllowsNegative(): void
    {
        $field = new Number('temperature');
        $field->init();
        $field->withUnsigned(false);
        $field->setValue('-5');
        $this->assertSame(-5, $field->value);
    }

    public function testMinConstraint(): void
    {
        $field = new Number('quantity');
        $field->init();
        $field->setMin(1);
        $field->setValue('0');
        $this->assertSame(1, $field->value);
    }

    public function testMaxConstraint(): void
    {
        $field = new Number('quantity');
        $field->init();
        $field->setMax(100);
        $field->setValue('150');
        $this->assertSame(100, $field->value);
    }

    public function testFloatMode(): void
    {
        $field = new Number('price');
        $field->init();
        $field->withFloat();
        $field->setValue('3.14');
        $this->assertSame(3.14, $field->value);
    }

    public function testFilterSetsFieldValue(): void
    {
        $field = new Number('age');
        $field->init();
        $data = new FormData(['age' => '25']);

        $field->filter($data);

        $this->assertSame(25, $field->value);
    }

    public function testFloatModeStillDropsTheSign(): void
    {
        $field = new Number('price');
        $field->init();
        $field->withFloat();
        $field->setValue('-2.5');
        $this->assertSame(2.5, $field->value);
    }

    public function testSignedMinRaisesALowerNegativeValue(): void
    {
        $field = new Number('temperature');
        $field->init();
        $field->withUnsigned(false);
        $field->setMin(-10);

        $this->assertSame(-10, $field->setValue('-20')->value);
        $this->assertSame(-5, $field->setValue('-5')->value);
    }

    public static function decimalModes(): array
    {
        return [
            'decimal'     => [true, 3.75],
            'not decimal' => [false, 3],
        ];
    }

    #[DataProvider('decimalModes')]
    public function testWithDecimalSwitchesInitToFloatValues(bool $decimal, int|float $expected): void
    {
        $field = new Number('price');
        $field->withDecimal($decimal);
        $field->init();

        $field->setValue('3.75');

        $this->assertSame($expected, $field->value);
    }

    public static function minsMadeUnsigned(): array
    {
        return [
            'a negative min is raised to 0' => [-10, 0],
            'a positive min is kept'        => [5, 5],
        ];
    }

    #[DataProvider('minsMadeUnsigned')]
    public function testWithUnsignedNeverKeepsANegativeMin(int $min, int $expected): void
    {
        $field = new Number('quantity');
        $field->init();
        $field->withUnsigned(false);
        $field->setMin($min);

        $field->withUnsigned();

        $this->assertSame($expected, $field->toData()['attrs']['min']);
    }

    public static function submittedNumbers(): array
    {
        return [
            'below min'       => [1, 3],
            'above max'       => [20, 10],
            'string above'    => ['20', 10],
            'in range'        => [5, 5],
            'on the boundary' => [10, 10],
        ];
    }

    #[DataProvider('submittedNumbers')]
    public function testValidateClampsTheSubmittedNumberIntoRange(int|string $submitted, int $expected): void
    {
        $field = new Number('quantity');
        $field->init();
        $field->setMin(3);
        $field->setMax(10);
        $data = new FormData(['quantity' => $submitted]);

        $this->assertTrue($field->validate($data));
        $this->assertSame($expected, $data->get('quantity'));
    }

    public function testValidateLeavesTheDataAloneWithoutBounds(): void
    {
        $field = new Number('quantity');
        $field->init();
        $data = new FormData(['quantity' => 999]);

        $this->assertTrue($field->validate($data));
        $this->assertSame(999, $data->get('quantity'));
    }

    public function testBoundsAndStepAreRendered(): void
    {
        $field = new Number('price');
        $field->init();
        $field->setMin(1)->setMax(100)->setStep('0.5');
        $field->setValue('42');

        $attrs = $field->toData()['attrs'];

        $this->assertSame('number', $attrs['type']);
        $this->assertSame('42', $attrs['value']);
        $this->assertSame(1, $attrs['min']);
        $this->assertSame(100, $attrs['max']);
        $this->assertSame('0.5', $attrs['step']);
    }

    public function testZeroBoundsAndStepAreRendered(): void
    {
        $field = new Number('offset');
        $field->init();
        $field->setMin(0)->setMax(0)->setStep(0);

        $attrs = $field->toData()['attrs'];

        $this->assertSame(0, $attrs['min']);
        $this->assertSame(0, $attrs['max']);
        $this->assertSame(0, $attrs['step']);
    }

    public function testUnsetBoundsAndStepAreLeftOut(): void
    {
        $field = new Number('quantity');
        $field->init();

        $attrs = $field->toData()['attrs'];

        $this->assertArrayNotHasKey('min', $attrs);
        $this->assertArrayNotHasKey('max', $attrs);
        $this->assertArrayNotHasKey('step', $attrs);
    }

    /**
     * D19 (2026-10-10): setValue('') stored 0, so a required Number left empty
     * passed (0 is a value). An empty submission is no number; 0 still is one.
     */
    public static function emptyNumbers(): array
    {
        return [
            'empty string' => [''],
            'null' => [null],
            'blank' => ['   '],
            'form feed' => ["\f"],
        ];
    }

    #[DataProvider('emptyNumbers')]
    public function testAnEmptyValueStaysEmpty(?string $value): void
    {
        $field = new Number('n');

        $this->assertNull($field->setValue($value)->getValue());
        $this->assertTrue($field->isEmpty());
    }

    #[DataProvider('emptyNumbers')]
    public function testARequiredNumberLeftEmptyFails(?string $posted): void
    {
        $field = (new Number('n'))->withRequired();
        $data = new FormData(['n' => $posted]);

        $field->filter($data);

        $this->assertNull($data->get('n'));
        $this->assertFalse($field->validate($data));
        $this->assertNotEmpty($field->errors);
    }

    public function testZeroIsAValue(): void
    {
        $field = (new Number('n'))->withRequired();
        $data = new FormData(['n' => '0']);

        $field->filter($data);

        $this->assertSame(0, $data->get('n'));
        $this->assertSame(0, $field->getValue());
        $this->assertTrue($field->validate($data));
    }

    public function testAnOptionalNumberLeftEmptyPassesAndStaysEmpty(): void
    {
        $field = (new Number('n'))->setMin(5);
        $data = new FormData(['n' => '']);

        $field->filter($data);

        $this->assertTrue($field->validate($data));
        $this->assertNull($data->get('n'), 'the min only clamps a number, not the absence of one');
    }
}
