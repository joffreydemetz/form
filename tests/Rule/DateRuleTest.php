<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\DateRule;

class DateRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return new DateRule();
    }

    public static function accepted(): array
    {
        return [
            'a date' => ['2024-06-15'],
            'date and minutes' => ['2024-06-15 14:30'],
            'date and seconds' => ['2024-06-15 14:30:59'],
            'empty (not checked)' => [''],
        ];
    }

    public static function rejected(): array
    {
        return [
            'a word' => ['not-a-date'],
            'day first' => ['15/06/2024'],
            'ISO T separator' => ['2024-06-15T14:30'],
        ];
    }
}
