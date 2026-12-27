<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\FormError;
use JDZ\Form\Rule\PatternRule;

/**
 * A hex colour ('color'): "#" and six hex digits.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ColorRule extends PatternRule
{
    public protected(set) string $name = 'color';
    public protected(set) string $pattern = '^#[A-Fa-f0-9]{6}$';
    public protected(set) string $message = 'Invalid hex color';
    public protected(set) ?FormError $errorCode = FormError::INVALID_COLOR;
}
