<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\DateLtRule;

class DateLtRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return (new DateLtRule())->setCompareTo('end');
    }

    public static function accepted(): array
    {
        return [
            'earlier' => ['2024-01-01', ['end' => '2024-12-31']],
            'no control date' => ['2025-01-01', ['end' => '']],
            'empty (not checked)' => ['', ['end' => '2024-01-01']],
        ];
    }

    public static function rejected(): array
    {
        return [
            'later' => ['2025-01-01', ['end' => '2024-12-31']],
            'same day' => ['2024-12-31', ['end' => '2024-12-31']],
        ];
    }
}
