<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\PatternRule;

class PatternRuleTest extends RuleTestCase
{
    protected function rule(): Rule
    {
        return (new PatternRule())->setPattern('^[0-9]+$');
    }

    public static function accepted(): array
    {
        return [
            'digits' => ['12345'],
            'empty (not checked)' => [''],
        ];
    }

    public static function rejected(): array
    {
        return [
            'letters' => ['abc'],
            'trailing letter' => ['12a'],
        ];
    }

    public function testAPatternIsRequired(): void
    {
        $this->expectException(\LogicException::class);

        $this->check(new PatternRule(), '123');
    }
}
