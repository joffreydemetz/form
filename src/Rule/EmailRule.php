<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * An e-mail address ('email'), as PHP's FILTER_VALIDATE_EMAIL sees it.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class EmailRule extends Rule
{
    public protected(set) string $name = 'email';
    public protected(set) string $message = 'Invalid email address';
    public protected(set) ?FormError $errorCode = FormError::INVALID_EMAIL;

    /**
     * Passes when the field is empty.
     *
     * @throws InvalidException when the value is not a valid address
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if (false === $field->isEmpty()) {
            foreach ($this->texts($field, $data) as $text) {
                if (null === $text || false === \filter_var($text, \FILTER_VALIDATE_EMAIL)) {
                    throw new InvalidException($this->message, $this->errorCode);
                }
            }
        }
    }
}
