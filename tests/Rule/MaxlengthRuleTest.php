<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Rule\MaxlengthRule;
use JDZ\Form\Field\Text;
use JDZ\Form\FormData;

class MaxlengthRuleTest extends TestCase
{
    public function testTruncatesValueExceedingMaxlength(): void
    {
        $rule = new MaxlengthRule();
        $field = new Text('test');
        $field->setMaxlength(5);
        $field->setValue('abcdefgh');
        $data = new FormData(['test' => 'abcdefgh']);

        $rule->execute($field, $data);

        $this->assertSame('abcde', $data->get('test'));
    }

    public function testDoesNotTruncateWithinLimit(): void
    {
        $rule = new MaxlengthRule();
        $field = new Text('test');
        $field->setMaxlength(10);
        $field->setValue('hello');
        $data = new FormData(['test' => 'hello']);

        $rule->execute($field, $data);

        $this->assertSame('hello', $data->get('test'));
    }

    public function testCountsCharactersNotBytes(): void
    {
        // like the HTML maxlength and a utf8mb4 VARCHAR: "é" is one character
        $rule = new MaxlengthRule();

        $field = new Text('test');
        $field->setMaxlength(4);
        $field->setValue('café');
        $data = new FormData(['test' => 'café']);
        $rule->execute($field, $data);
        $this->assertSame('café', $data->get('test'), 'four characters fit in four');

        $field = new Text('test');
        $field->setMaxlength(5);
        $field->setValue('éléphant');
        $data = new FormData(['test' => 'éléphant']);
        $rule->execute($field, $data);
        $this->assertSame('éléph', $data->get('test'), 'cut after five characters, never inside one');
        $this->assertTrue(mb_check_encoding($data->get('test'), 'UTF-8'));
    }

    public function testCutsEachValueOfAnArrayNameInput(): void
    {
        // like the HTML maxlength on each input[name="test[]"]; it used to be a TypeError
        $rule = new MaxlengthRule();
        $field = new Text('test');
        $field->setMaxlength(3);
        $field->withArrayName();
        $field->setValue(['abcdef', 'ab', 7]);
        $data = new FormData(['test' => ['abcdef', 'ab', 7]]);

        $rule->execute($field, $data);

        $this->assertSame(['abc', 'ab', 7], $data->get('test'));
        $this->assertSame(['abc', 'ab', 7], $field->getValue());
    }
}
