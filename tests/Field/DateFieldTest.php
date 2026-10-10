<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Date;
use JDZ\Form\FormData;

class DateFieldTest extends TestCase
{
    public function testSetValueSanitizesDate(): void
    {
        $field = new Date('birthdate');
        $field->init();
        $field->setValue('2024-06-15');
        $this->assertSame('2024-06-15', $field->value);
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

    public function testToStaticReturnsReadableDate(): void
    {
        $field = new Date('birthdate');
        $field->init();
        $field->setValue('2024-06-15');

        $static = $field->toStatic();
        $this->assertNotEmpty($static);
    }
}
