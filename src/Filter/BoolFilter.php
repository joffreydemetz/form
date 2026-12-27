<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Filter;

/**
 * A boolean ('bool'): the trimmed value cast to bool, so "0", "" and a blank
 * string are false, any other string ("no" included) is true.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class BoolFilter extends Filter
{
    public protected(set) string $name = 'bool';

    /**
     * @param mixed $value
     */
    protected function clean(mixed $value): mixed
    {
        $value = parent::clean($value);

        return (bool) $value;
    }
}
