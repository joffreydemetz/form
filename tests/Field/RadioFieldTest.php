<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Radio;
use JDZ\Form\FormData;

class RadioFieldTest extends TestCase
{
    public function testACheckedOptionRendersAsACheckedRadio(): void
    {
        $field = new Radio('color');
        $field->setCheckboxValue('blue')->setCheckboxLabel('Blue')->withChecked();

        $data = $field->toData();

        $this->assertSame('radio', $data['renderer']);
        $this->assertSame('radio', $data['attrs']['type']);
        $this->assertSame('blue', $data['attrs']['value']);
        $this->assertSame('checked', $data['attrs']['checked']);
        $this->assertSame('Blue', $data['label']);
    }

    public function testAnUncheckedOptionHasNoCheckedAttribute(): void
    {
        $field = new Radio('color');
        $field->setCheckboxValue('blue');

        $this->assertArrayNotHasKey('checked', $field->toData()['attrs']);
    }

    public function testFillingTheFormKeepsTheOptionValue(): void
    {
        $field = new Radio('color');
        $field->setCheckboxValue('blue');
        $data = new FormData(['color' => 'red']);

        $field->onFillValues($data);

        $this->assertSame('blue', $field->toData()['attrs']['value']);
        $this->assertSame('red', $data->get('color'), 'the submitted choice stays in the data');
    }
}
