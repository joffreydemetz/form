<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\LtRule;

class LtRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return (new LtRule())->setCompareTo('max');
    }

    public static function accepted(): array
    {
        return [
            'smaller' => ['3', ['max' => '10']],
            'empty (not checked)' => ['', ['max' => '10']],
        ];
    }

    public static function rejected(): array
    {
        return [
            'greater' => ['15', ['max' => '10']],
            'equal' => ['10', ['max' => '10']],
        ];
    }
}
