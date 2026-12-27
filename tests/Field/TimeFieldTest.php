<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use JDZ\Form\Field\Time;
use JDZ\Form\FormData;

class TimeFieldTest extends TestCase
{
    public static function times(): array
    {
        return [
            'hours and minutes'    => ['09:30', '09:30'],
            'the last minute'      => ['23:59', '23:59'],
            'seconds are dropped'  => ['09:30:45', '09:30'],
            'one-digit hour'       => ['9:05', '09:05'],
            // D20: out of range is no time, it used to be clamped to a wrong one
            'hours out of range'   => ['25:30', ''],
            'minutes out of range' => ['12:75', ''],
            'both out of range'    => ['24:60', ''],
        ];
    }

    #[DataProvider('times')]
    public function testTheValueIsRenderedAsHoursAndMinutes(string $value, string $expected): void
    {
        $field = new Time('opens');
        $field->setValue($value);

        $this->assertSame($expected, $field->toData()['attrs']['value']);
    }

    #[DataProvider('times')]
    public function testToStaticShowsHoursAndMinutes(string $value, string $expected): void
    {
        $field = new Time('opens');
        $field->setValue($value);

        $this->assertSame($expected, $field->toStatic());
    }

    public function testBoundsAreRenderedAsHoursAndMinutes(): void
    {
        $field = new Time('opens');
        $field->setMin('08:00:00');
        $field->setMax('18:75');

        $attrs = $field->toData()['attrs'];

        $this->assertSame('time', $attrs['type']);
        $this->assertSame('08:00', $attrs['min']);
        // an unreadable bound is left out (D20), it used to be clamped to 18:00
        $this->assertArrayNotHasKey('max', $attrs);
    }

    public function testUnsetBoundsAreLeftOut(): void
    {
        $attrs = (new Time('opens'))->toData()['attrs'];

        $this->assertArrayNotHasKey('min', $attrs);
        $this->assertArrayNotHasKey('max', $attrs);
    }

    /**
     * D20 (2026-10-10): an empty or unreadable time was stored as 00:00 — a
     * real time. It is no time: null, rendered empty, NULL in the column.
     */
    public static function noTimes(): array
    {
        return [
            'empty' => [''],
            'null' => [null],
            'blank' => ['  '],
            'words' => ['midi'],
            'hours out of range' => ['25:30'],
            'minutes out of range' => ['12:75'],
        ];
    }

    #[DataProvider('noTimes')]
    public function testNoTimeIsNull(?string $value): void
    {
        $field = (new Time('opens'))->setValue($value);

        $this->assertNull($field->getValue());
        $this->assertSame('', $field->toData()['attrs']['value']);
        $this->assertSame('', $field->toStatic());
    }

    #[DataProvider('noTimes')]
    public function testAPostedNoTimeIsStoredAsNull(?string $posted): void
    {
        $field = new Time('opens');
        $data = new FormData(['opens' => $posted]);

        $field->filter($data);

        $this->assertNull($data->get('opens'));
        $this->assertNull($field->getValue());
    }

    public static function readTimes(): array
    {
        return [
            'one-digit hour' => ['9:30', '09:30'],
            'two digits' => ['09:30', '09:30'],
            'seconds dropped' => ['09:30:45', '09:30'],
            'from the column' => ['18:00:00', '18:00'],
            'midnight' => ['00:00', '00:00'],
        ];
    }

    #[DataProvider('readTimes')]
    public function testATimeIsReadAsHoursAndMinutes(string $value, string $expected): void
    {
        $field = new Time('opens');
        $data = new FormData(['opens' => $value]);

        $field->filter($data);

        $this->assertSame($expected, $data->get('opens'));
        $this->assertSame($expected, $field->getValue());
        $this->assertSame($expected, $field->toData()['attrs']['value']);
    }
}
