<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule\CompareRule;

/**
 * The field's value must be greater than the control field's value ('gt'), both cast to int.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class GtRule extends CompareRule
{
    public protected(set) string $name = 'gt';
    public protected(set) string $message = 'Field integer value <= Control integer value';
    public protected(set) ?FormError $errorCode = FormError::NOT_GREATER_THAN;

    /**
     * Passes when the field is empty. A decimal is cut to its integer part, a missing
     * control value counts as 0.
     *
     * @throws InvalidException when the value is not greater
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if (false === $field->isEmpty()) {
            $value1 = (int) $data->get($field->getName());
            $value2 = (int) $data->get($this->compareTo);

            if ($value1 <= $value2) {
                throw new InvalidException($this->message, $this->errorCode);
            }
        }
    }
}
