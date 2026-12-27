<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Year;
use JDZ\Form\FormData;
use JDZ\Form\FormError;

class YearFieldTest extends TestCase
{
    public function testAYearIsRenderedAsANumberInput(): void
    {
        $field = new Year('vintage');
        $field->setMin('1990');
        $field->setMax('2030');
        $field->setValue('2024');

        $attrs = $field->toData()['attrs'];

        $this->assertSame('number', $attrs['type']);
        $this->assertSame('2024', $attrs['value']);
        $this->assertSame('1990', $attrs['min']);
        $this->assertSame('2030', $attrs['max']);
        $this->assertSame('2024', $field->toStatic());
    }

    public function testValidateChecksAYearNotAFullDate(): void
    {
        $field = new Year('vintage');
        $field->setValue('2024');

        $this->assertTrue($field->validate(new FormData(['vintage' => '2024'])));
    }

    public function testValidateRejectsAnythingButAYear(): void
    {
        $field = new Year('vintage');
        $field->setValue('2024');

        $this->assertFalse($field->validate(new FormData(['vintage' => 'last year'])));
        $this->assertSame(FormError::INVALID_DATE, $field->errors[0]->code);
    }

    public function testAFullDateIsNoYearNotACrash(): void
    {
        $field = new Year('y');
        $field->setValue('2024-06-15');

        $this->assertSame('', $field->getValue());
    }
}
