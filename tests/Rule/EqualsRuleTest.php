<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\EqualsRule;

class EqualsRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return (new EqualsRule())->setCompareTo('password');
    }

    public static function accepted(): array
    {
        return [
            'same value' => ['secret123', ['password' => 'secret123']],
            'empty (not checked)' => ['', ['password' => 'secret123']],
        ];
    }

    public static function rejected(): array
    {
        return [
            'different' => ['different', ['password' => 'secret123']],
            'case differs' => ['Secret123', ['password' => 'secret123']],
        ];
    }
}
