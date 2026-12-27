<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use JDZ\Form\Field\Date;
use JDZ\Form\FormData;
use JDZ\Form\FormError;

class DateFieldTest extends TestCase
{
    public static function storedValues(): array
    {
        return [
            'a date'                => ['2024-06-15', '2024-06-15'],
            'unpadded parts'        => ['2024-6-5', '2024-06-05'],
            'the MySQL zero date'   => ['0000-00-00', ''],
            'the 1000-01-01 marker' => ['1000-01-01 00:00:00', ''],
            'empty'                 => ['', ''],
            'null'                  => [null, ''],
        ];
    }

    #[DataProvider('storedValues')]
    public function testSetValueSanitizesDate(?string $value, string $expected): void
    {
        $field = new Date('birthdate');
        $field->init();
        $field->setValue($value);
        $this->assertSame($expected, $field->value);
    }

    public function testValidatesDateFormat(): void
    {
        $field = new Date('birthdate');
        $field->init();
        $field->setValue('2024-06-15');
        $data = new FormData(['birthdate' => '2024-06-15']);

        $result = $field->validate($data);
        $this->assertTrue($result);
    }

    public function testValidatingTwiceAddsTheDateRuleOnce(): void
    {
        $field = new Date('birthdate');
        $field->init();
        $field->setValue('2024-06-15');
        $data = new FormData(['birthdate' => '2024-06-15']);

        $this->assertTrue($field->validate($data));
        $this->assertTrue($field->validate($data));
        $this->assertSame(['date'], array_keys($field->rules));
    }

    public function testValidateRejectsSubmittedDataThatIsNotADate(): void
    {
        $field = new Date('birthdate');
        $field->init();
        $field->setErrorMessage('Enter a valid date');
        $field->setValue('2024-06-15');

        $this->assertFalse($field->validate(new FormData(['birthdate' => '15/06/2024'])));
        $this->assertCount(1, $field->errors);
        $this->assertSame(FormError::INVALID_DATE, $field->errors[0]->code);
        $this->assertSame('Enter a valid date', $field->errors[0]->message);
    }

    public function testToStaticReturnsReadableDate(): void
    {
        $field = new Date('birthdate');
        $field->init();
        $field->setValue('2024-06-15');

        $this->assertSame('15/06/2024', $field->toStatic());
    }

    public function testAZeroDateHasNothingToShow(): void
    {
        $field = new Date('birthdate');
        $field->setValue('0000-00-00');

        $this->assertSame('', $field->toStatic());
        $this->assertTrue($field->isStaticEmpty());
    }

    public function testADisabledDateIsShownReadable(): void
    {
        $field = new Date('birthdate');
        $field->setValue('2024-06-15');
        $field->withDisabled();

        $data = $field->toData();

        $this->assertTrue($data['static']);
        $this->assertSame('15/06/2024', $data['staticValue']);
    }

    public function testTheValueAndBoundsAreRenderedAsInputDates(): void
    {
        $field = new Date('birthdate');
        $field->setMin('1900-1-1');
        $field->setMax('2024-12-31');
        $field->setValue('2024-6-5');

        $attrs = $field->toData()['attrs'];

        $this->assertSame('date', $attrs['type']);
        $this->assertSame('2024-06-05', $attrs['value']);
        $this->assertSame('1900-01-01', $attrs['min']);
        $this->assertSame('2024-12-31', $attrs['max']);
        $this->assertSame('[0-9]{4}-[0-9]{2}-[0-9]{2}', $attrs['pattern']);
    }

    public function testUnsetOrZeroBoundsAreLeftOut(): void
    {
        $field = new Date('birthdate');
        $field->setMin('0000-00-00');

        $attrs = $field->toData()['attrs'];

        $this->assertArrayNotHasKey('min', $attrs);
        $this->assertArrayNotHasKey('max', $attrs);
    }

    public static function unparsableDates(): array
    {
        return [
            'a word'          => ['garbage'],
            'day first'       => ['15/06/2024'],
            'trailing junk'   => ['2024-06-15xyz'],
        ];
    }

    #[DataProvider('unparsableDates')]
    public function testAnUnparsableDateIsNoValueNotACrash(string $posted): void
    {
        $field = new Date('d');
        $field->setValue($posted);
        $field->setMin($posted);
        $field->setMax($posted);

        $this->assertSame('', $field->getValue());
        $this->assertSame('', $field->min);
        $this->assertSame('', $field->max);
    }

    public function testAFormSubmittingAnUnparsableDateDoesNotCrash(): void
    {
        $field = new Date('d');
        $field->init();
        $data = new FormData(['d' => 'garbage']);

        $field->filter($data);

        $this->assertSame('', $field->getValue());
    }
}
