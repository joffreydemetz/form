<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\FormError;
use JDZ\Form\Rule\PatternRule;

/**
 * A password policy ('password'). It has no pattern of its own: a Password field
 * sets the one built from its policy.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class PasswordRule extends PatternRule
{
    public protected(set) string $name = 'password';
    public protected(set) string $message = 'Invalid password';
    public protected(set) ?FormError $errorCode = FormError::INVALID_PASSWORD;
}
