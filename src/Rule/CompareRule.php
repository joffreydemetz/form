<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use Carbon\Carbon;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * The base of the rules that compare a field's value with another field's value,
 * read from the data under the name given to setCompareTo().
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class CompareRule extends Rule
{
    public string $name = 'compare';
    public string $message = 'Compare failed';
    public ?FormError $errorCode = FormError::COMPARE_FAILED;
    public $compareTo;

    /**
     * The name of the field to compare with; a missing value in the data reads as null.
     */
    public function setCompareTo(string $compareTo): static
    {
        $this->compareTo = $compareTo;
        return $this;
    }

    /**
     * A date to compare, or null when the value cannot be parsed (Carbon throws).
     */
    protected function toDate(mixed $value): ?Carbon
    {
        try {
            return new Carbon($value);
        } catch (\InvalidArgumentException $e) {
            return null;
        }
    }
}
