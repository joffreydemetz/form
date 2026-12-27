<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Field\Text;
use JDZ\Form\FormData;
use JDZ\Form\Rule;
use JDZ\Form\Rule\RequiredRule;

class RequiredRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return new RequiredRule();
    }

    public static function accepted(): array
    {
        return [
            'a value' => ['hello'],
            'zero is a value' => ['0'],
        ];
    }

    public static function rejected(): array
    {
        return [
            'empty' => [''],
        ];
    }

    /**
     * RequiredRule only checks a field marked required.
     */
    protected function field(string $value): Text
    {
        return parent::field($value)->withRequired();
    }

    public function testAnOptionalFieldMayBeEmpty(): void
    {
        $this->expectNotToPerformAssertions();

        $field = new Text('value');
        $field->setValue('');
        (new RequiredRule())->execute($field, new FormData(['value' => '']));
    }
}
