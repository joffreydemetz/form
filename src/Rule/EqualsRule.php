<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule\CompareRule;

/**
 * The field's value must be the control field's value ('equals'), compared
 * strictly: a password and its confirmation.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class EqualsRule extends CompareRule
{
    public protected(set) string $name = 'equals';
    public protected(set) string $message = 'Values do not match';
    public protected(set) ?FormError $errorCode = FormError::VALUES_NOT_EQUAL;

    /**
     * Passes when the field is empty.
     *
     * @throws InvalidException when the two values differ (type included)
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if (false === $field->isEmpty()) {
            $value1 = $data->get($field->getName());
            $value2 = $data->get($this->compareTo);

            if ($value1 !== $value2) {
                throw new InvalidException($this->message, $this->errorCode);
            }
        }
    }
}
