<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\TelRule;

class TelRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return new TelRule();
    }

    public static function accepted(): array
    {
        return [
            'international' => ['+33123456789'],
            'dotted' => ['01.23.45.67.89'],
            'dashes and brackets' => ['(01)23-45-67'],
            'empty (not checked)' => [''],
        ];
    }

    public static function rejected(): array
    {
        return [
            'too short' => ['123'],
            'too long' => ['0123456789012345'],
            'spaces' => ['01 23 45 67 89'],
            'letters' => ['abcdefgh'],
        ];
    }
}
