<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Filter;

/**
 * A phone number ('tel'): only digits and + . - ( ) are kept.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class TelFilter extends Filter
{
    public string $name = 'tel';

    /**
     * Spaces and every character but digits and + . - ( ) are removed
     * ("+33 (0)6 12.34-56" -> "+33(0)612.34-56").
     *
     * @param mixed $value
     */
    public function clean($value): mixed
    {
        $value = parent::clean($value);

        if ('' !== $value) {
            $value = preg_replace("/[^0-9\+\.\-\(\)]/", "", $value);
        }

        return $value;
    }
}
