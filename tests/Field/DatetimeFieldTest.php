<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use JDZ\Form\Field\Datetime;
use JDZ\Form\FormData;
use JDZ\Form\FormError;

class DatetimeFieldTest extends TestCase
{
    public static function storedValues(): array
    {
        return [
            'a stored datetime'          => ['2024-06-15 10:20:30', '2024-06-15 10:20:30'],
            'a browser value'            => ['2024-06-15T10:20', '2024-06-15 10:20:00'],
            'a browser value with secs'  => ['2024-06-15T10:20:30', '2024-06-15 10:20:30'],
            'the MySQL zero datetime'    => ['0000-00-00 00:00:00', ''],
            'empty'                      => ['', ''],
        ];
    }

    #[DataProvider('storedValues')]
    public function testSetValueStoresASqlDatetime(string $value, string $expected): void
    {
        $field = new Datetime('starts');
        $field->setValue($value);

        $this->assertSame($expected, $field->value);
    }

    public function testTheValueAndBoundsAreRenderedAsDatetimeLocal(): void
    {
        $field = new Datetime('starts');
        $field->setMin('2024-01-01T08:00');
        $field->setMax('2024-12-31 18:30:00');
        $field->setValue('2024-06-15 09:05:00');

        $attrs = $field->toData()['attrs'];

        $this->assertSame('datetime-local', $attrs['type']);
        $this->assertSame('2024-06-15T09:05', $attrs['value']);
        $this->assertSame('2024-01-01T08:00', $attrs['min']);
        $this->assertSame('2024-12-31T18:30', $attrs['max']);
    }

    public function testToStaticShowsTheDateAndTime(): void
    {
        $field = new Datetime('starts');
        $field->setValue('2024-06-15 09:05:00');

        $this->assertSame('15/06/2024 09:05', $field->toStatic());
    }

    public function testValidateAcceptsAStoredDatetime(): void
    {
        $field = new Datetime('starts');
        $field->setValue('2024-06-15 10:20:00');

        $this->assertTrue($field->validate(new FormData(['starts' => '2024-06-15 10:20:00'])));
        $this->assertSame([], $field->errors);
    }

    public function testValidateRejectsADateWithoutTime(): void
    {
        $field = new Datetime('starts');
        $field->setValue('2024-06-15 10:20:00');

        $this->assertFalse($field->validate(new FormData(['starts' => '2024-06-15'])));
        $this->assertSame(FormError::INVALID_DATE, $field->errors[0]->code);
    }

    public function testADateWithoutTimeIsNoValueNotACrash(): void
    {
        $field = new Datetime('at');
        $field->setValue('2024-06-15');

        $this->assertSame('', $field->getValue());
    }
}
