<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\ColorRule;

class ColorRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return new ColorRule();
    }

    public static function accepted(): array
    {
        return [
            'uppercase hex' => ['#FF0000'],
            'lowercase hex' => ['#ff00aa'],
            'empty (not checked)' => [''],
        ];
    }

    public static function rejected(): array
    {
        return [
            'a word' => ['notacolor'],
            'three digits' => ['#FFF'],
            'no hash' => ['FF0000'],
            'not hexadecimal' => ['#GG0000'],
        ];
    }
}
