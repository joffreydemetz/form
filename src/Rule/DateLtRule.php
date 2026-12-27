<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule\CompareRule;

/**
 * The field's date must come before the control field's date ('dateLt').
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class DateLtRule extends CompareRule
{
    public protected(set) string $name = 'dateLt';
    public protected(set) string $message = 'Field date value >= Control date value';
    public protected(set) ?FormError $errorCode = FormError::DATE_NOT_LT;

    /**
     * Passes when the field is empty, or the control value is missing, '' or does
     * not parse.
     *
     * @throws InvalidException FormError::INVALID_DATE when the field's date does not
     *                          parse; the rule's code when it is not before the control date
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if (false === $field->isEmpty()) {
            $value1 = $data->get($field->getName());
            $value2 = $data->get($this->compareTo);

            // a control field missing from the data is no date (Carbon would read null as now)
            if (null !== $value2 && '' !== $value2) {
                $date1 = $this->toDate($value1);
                if (null === $date1) {
                    throw new InvalidException(FormError::INVALID_DATE->value, FormError::INVALID_DATE);
                }

                // an unparsable control date is reported by the control field's own rule
                $date2 = $this->toDate($value2);
                if (null === $date2) {
                    return;
                }

                if ($date1 >= $date2) {
                    throw new InvalidException($this->message, $this->errorCode);
                }
            }
        }
    }
}
