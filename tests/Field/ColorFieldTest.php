<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Color;
use JDZ\Form\FormData;

class ColorFieldTest extends TestCase
{
    public function testSanitizesValidColorValue(): void
    {
        $field = new Color('color');
        $field->init();
        $field->setValue('#FF0000');
        $this->assertSame('#FF0000', $field->value);
    }

    public function testSanitizesInvalidColorToEmpty(): void
    {
        $field = new Color('color');
        $field->init();
        $field->setValue('notacolor');
        $this->assertSame('', $field->value);
    }

    public function testValidatesHexColor(): void
    {
        $field = new Color('color');
        $field->init();
        $field->setValue('#FF0000');
        $data = new FormData(['color' => '#FF0000']);

        $result = $field->validate($data);
        $this->assertTrue($result);
    }

    public function testAShorthandColorIsAccepted(): void
    {
        $field = new Color('color');
        $field->init();
        $data = new FormData(['color' => 'abc']);

        $field->filter($data);

        $this->assertTrue($field->validate($data));
        $this->assertSame('#AABBCC', $field->getValue());
    }
}
