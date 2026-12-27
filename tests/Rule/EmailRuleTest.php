<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\EmailRule;

class EmailRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return new EmailRule();
    }

    public static function accepted(): array
    {
        return [
            'plain' => ['user@example.com'],
            'dots, plus and subdomain' => ['first.last+tag@sub.example.org'],
            'empty (not checked)' => [''],
        ];
    }

    public static function rejected(): array
    {
        return [
            'no at sign' => ['userexample.com'],
            'a word' => ['not-an-email'],
            'no domain' => ['user@'],
            'no local part' => ['@example.com'],
            'a space' => ['user@exa mple.com'],
        ];
    }
}
