<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Week;
use JDZ\Form\FormData;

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

    public function testTheBrowserWeekIsStoredAsItsMonday(): void
    {
        $field = new Week('w');
        $field->setValue('2024-W24');

        $this->assertSame('2024-06-10', $field->getValue());
        $this->assertSame('2024-W24', $field->toData()['attrs']['value']);
    }

    public function testTheWeekBelongsToItsIsoYear(): void
    {
        // 30 December 2024 is in week 1 of 2025
        $field = new Week('w');
        $field->setValue('2024-12-30');

        $this->assertSame('2025-W01', $field->toData()['attrs']['value']);
        $this->assertSame('2025 W-01', $field->toStatic());
    }

    public function testAPostedWeekPassesValidation(): void
    {
        // the Form path: filter() stores the week as its monday, then validate()
        $field = new Week('w');
        $data = new FormData(['w' => '2024-W24']);
        $field->filter($data);

        $this->assertSame('2024-06-10', $data->get('w'));
        $this->assertTrue($field->validate($data));
    }
}
