<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Week;

class WeekFieldTest extends TestCase
{
    public function testToStaticShowsTheYearAndWeekNumber(): void
    {
        $field = new Week('week');
        $field->setValue('2024-06-15');

        $this->assertSame('2024 W-24', $field->toStatic());
    }

    public function testAZeroDateHasNothingToShow(): void
    {
        $field = new Week('week');
        $field->setValue('0000-00-00');

        $this->assertSame('', $field->toStatic());
        $this->assertTrue($field->isStaticEmpty());
    }
}
