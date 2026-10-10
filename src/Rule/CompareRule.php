<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use Carbon\Carbon;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class CompareRule extends Rule
{
    public string $name = 'compare';
    public string $message = 'Compare failed';
    public ?FormError $errorCode = FormError::COMPARE_FAILED;
    public $compareTo;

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
