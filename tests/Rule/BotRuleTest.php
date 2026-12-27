<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\BotRule;

class BotRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return new BotRule();
    }

    public static function accepted(): array
    {
        return [
            'an empty honeypot' => [''],
        ];
    }

    public static function rejected(): array
    {
        return [
            'a filled honeypot' => ['bot-filled-this'],
        ];
    }
}
