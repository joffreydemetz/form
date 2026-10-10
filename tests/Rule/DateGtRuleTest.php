<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\DateGtRule;

class DateGtRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return (new DateGtRule())->setCompareTo('start');
    }

    public static function accepted(): array
    {
        return [
            'later' => ['2024-12-31', ['start' => '2024-01-01']],
            'no control date' => ['2024-01-01', ['start' => '']],
            'empty (not checked)' => ['', ['start' => '2024-01-01']],
        ];
    }

    public static function rejected(): array
    {
        return [
            'earlier' => ['2023-01-01', ['start' => '2024-01-01']],
            'same day' => ['2024-01-01', ['start' => '2024-01-01']],
        ];
    }
}
