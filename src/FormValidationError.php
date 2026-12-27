<?php

declare(strict_types=1);

namespace JDZ\Form;

/**
 * One validation error: its code and its message, which may be prefixed with
 * the row's label in HTML (`<strong>Label</strong>: `).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class FormValidationError implements \Stringable
{
    /**
     * @param string $message the text shown to the user, possibly with the row's label in HTML
     */
    public function __construct(
        public FormError $code,
        public string $message,
    ) {}

    /**
     * The message.
     */
    public function __toString(): string
    {
        return $this->message;
    }
}
