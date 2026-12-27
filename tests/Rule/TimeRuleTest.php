<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\TimeRule;

class TimeRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return new TimeRule();
    }

    public static function accepted(): array
    {
        return [
            'hours and minutes' => ['14:30'],
            'with seconds' => ['14:30:00'],
            'empty (not checked)' => [''],
        ];
    }

    public static function rejected(): array
    {
        return [
            'a word' => ['abc'],
            'no colon' => ['1430'],
            'french style' => ['14h30'],
        ];
    }
}
