<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Text;
use JDZ\Form\FormData;
use JDZ\Form\Rule\MaxlengthRule;

class TextFieldTest extends TestCase
{
    public function testFilter(): void
    {
        $field = new Text('name');
        $data = new FormData(['name' => '  John  ']);

        $field->filter($data);

        $this->assertSame('John', $data->get('name'));
        $this->assertSame('John', $field->value);
    }

    public function testValidateRequired(): void
    {
        $field = new Text('name');
        $field->withRequired();
        $field->setValue('John');
        $data = new FormData(['name' => 'John']);

        $result = $field->validate($data);
        $this->assertTrue($result);
    }

    public function testValidateRequiredFailsWhenEmpty(): void
    {
        $field = new Text('name');
        $field->withRequired();
        $field->setValue('');
        $data = new FormData(['name' => '']);

        $result = $field->validate($data);
        $this->assertFalse($result);
        $this->assertNotEmpty($field->errors);
    }

    public function testImmutableFieldCannotBeChanged(): void
    {
        $field = new Text('name');
        $field->setValue('original');
        $field->withImmutable();
        $field->setValue('changed');

        $this->assertSame('original', $field->value);
    }

    public function testDisabledFieldErasesData(): void
    {
        $field = new Text('name');
        $field->withDisabled();
        $data = new FormData(['name' => 'John']);

        $field->filter($data);

        $this->assertNull($data->get('name'));
    }

    public function testOnFillValues(): void
    {
        $field = new Text('name');
        $data = new FormData(['name' => 'John']);

        $field->onFillValues($data);

        $this->assertSame('John', $field->value);
    }

    public function testOnFillValuesUsesDefault(): void
    {
        $field = new Text('name');
        $field->setDefault('default_name');
        $data = new FormData([]);

        $field->onFillValues($data);

        $this->assertSame('default_name', $field->value);
    }

    public function testValidatingAgainAfterAFixPasses(): void
    {
        $field = new Text('name');
        $field->withRequired();

        $empty = new FormData(['name' => '']);
        $field->filter($empty);
        $this->assertFalse($field->validate($empty));

        $filled = new FormData(['name' => 'Jane']);
        $field->filter($filled);
        $this->assertTrue($field->validate($filled), 'errors of a previous validation must not stick');
        $this->assertSame([], $field->errors);
    }

    public function testTheMaxlengthRuleIsAddedOnce(): void
    {
        $field = new Text('name');
        $data = new FormData(['name' => 'Jane']);

        $field->validate($data);
        $field->validate($data);

        $this->assertCount(1, array_filter($field->rules, fn($rule) => $rule instanceof MaxlengthRule));
    }

    public function testIsStaticEmptyWhenThereIsNothingToShow(): void
    {
        $field = new Text('name');
        $this->assertTrue($field->isStaticEmpty());

        $field->setValue('Jane');
        $this->assertFalse($field->isStaticEmpty());
    }
}
