<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use JDZ\Form\Field\Time;

class TimeFieldTest extends TestCase
{
    public static function times(): array
    {
        return [
            'hours and minutes'    => ['09:30', '09:30'],
            'the last minute'      => ['23:59', '23:59'],
            'seconds are dropped'  => ['09:30:45', '09:30'],
            'hours out of range'   => ['25:30', '00:30'],
            'minutes out of range' => ['12:75', '12:00'],
            'both out of range'    => ['24:60', '00:00'],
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
        $field->min = '08:00:00';
        $field->max = '18:75';

        $attrs = $field->toData()['attrs'];

        $this->assertSame('time', $attrs['type']);
        $this->assertSame('08:00', $attrs['min']);
        $this->assertSame('18:00', $attrs['max']);
    }

    public function testUnsetBoundsAreLeftOut(): void
    {
        $attrs = (new Time('opens'))->toData()['attrs'];

        $this->assertArrayNotHasKey('min', $attrs);
        $this->assertArrayNotHasKey('max', $attrs);
    }
}
