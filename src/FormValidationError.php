<?php

declare(strict_types=1);

namespace JDZ\Form;

/**
 * One validation error: its code and its message, which may be prefixed with
 * the row's label in HTML (`<strong>Label</strong>: `).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class FormValidationError implements \Stringable
{
    public readonly FormError $code;
    public readonly string $message;

    /**
     * @param string $message the text shown to the user, possibly with the row's label in HTML
     */
    public function __construct(FormError $code, string $message)
    {
        $this->code = $code;
        $this->message = $message;
    }

    /**
     * The message.
     */
    public function __toString(): string
    {
        return $this->message;
    }
}
