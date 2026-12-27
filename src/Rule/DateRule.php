<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\FormError;
use JDZ\Form\Rule\PatternRule;

/**
 * A date ('date'): "YYYY-MM-DD", with an optional " HH:MM" or " HH:MM:SS". Only
 * the shape is checked; a Date field sets its own stored format as the pattern.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class DateRule extends PatternRule
{
    public protected(set) string $name = 'date';
    public protected(set) string $pattern = '^([0-9]{4}-[0-9]{2}-[0-9]{2})(\s+[0-9]{2}:[0-9]{2}(:[0-9]{2})?)?$';
    public protected(set) string $message = 'Invalid date';
    public protected(set) ?FormError $errorCode = FormError::INVALID_DATE;
}
