<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\DateLtRule;
use JDZ\Form\Exception\RuleException;
use JDZ\Form\FormError;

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
            // it used to be compared with the current time
            'control field missing' => ['2999-01-01'],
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

    public function testAnUnparsableDateIsAnInvalidDate(): void
    {
        try {
            $this->check($this->rule(), 'not a date', ['end' => '2024-06-15']);
            $this->fail('an unparsable date must be a validation error, not a Carbon exception');
        } catch (RuleException $e) {
            $this->assertSame(FormError::INVALID_DATE, $e->errorCode);
        }
    }

    public function testAnUnparsableControlDateIsNotCompared(): void
    {
        // the control field's own date rule reports it
        $this->expectNotToPerformAssertions();

        $this->check($this->rule(), '2024-06-15', ['end' => 'not a date']);
    }
}
