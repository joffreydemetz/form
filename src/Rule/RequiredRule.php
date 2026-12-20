<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Exception\RequiredException;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * A required field must have a value ('required'). Field::validate() adds one to
 * any required field that has none.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class RequiredRule extends Rule
{
    public string $name = 'required';
    public string $message = 'Field is required';
    public ?FormError $errorCode = FormError::REQUIRED;

    /**
     * Passes when the field is not required.
     *
     * @throws RequiredException when the field is required and empty
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if (true === $field->required && true === $field->isEmpty()) {
            throw new RequiredException($this->message, $this->errorCode);
        }
    }
}
