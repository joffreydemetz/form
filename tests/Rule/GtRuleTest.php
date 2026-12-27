<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\GtRule;

class GtRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return (new GtRule())->setCompareTo('min');
    }

    public static function accepted(): array
    {
        return [
            'greater' => ['10', ['min' => '5']],
            'empty (not checked)' => ['', ['min' => '5']],
        ];
    }

    public static function rejected(): array
    {
        return [
            'smaller' => ['3', ['min' => '5']],
            'equal' => ['5', ['min' => '5']],
            'not a number (cast to 0)' => ['abc', ['min' => '0']],
        ];
    }
}
