<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Rule;
use JDZ\Form\Rule\DateGtRule;
use JDZ\Form\Exception\RuleException;
use JDZ\Form\FormError;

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
            // it used to be compared with the current time
            'control field missing' => ['2020-01-01'],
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

    public function testAnUnparsableDateIsAnInvalidDate(): void
    {
        try {
            $this->check($this->rule(), 'not a date', ['start' => '2024-06-15']);
            $this->fail('an unparsable date must be a validation error, not a Carbon exception');
        } catch (RuleException $e) {
            $this->assertSame(FormError::INVALID_DATE, $e->errorCode);
        }
    }

    public function testAnUnparsableControlDateIsNotCompared(): void
    {
        // the control field's own date rule reports it
        $this->expectNotToPerformAssertions();

        $this->check($this->rule(), '2024-06-15', ['start' => 'not a date']);
    }
}
