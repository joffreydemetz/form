<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\FormError;
use JDZ\Form\Rule\PatternRule;

/**
 * A phone number ('tel'): 7 to 15 of digits and + . - ( ), what TelFilter keeps.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class TelRule extends PatternRule
{
    public protected(set) string $name = 'tel';
    public protected(set) string $pattern = '^[0-9\+\.\-\(\)]{7,15}?$';
    public protected(set) string $message = 'Invalid phone number';
    public protected(set) ?FormError $errorCode = FormError::INVALID_TEL;
}
