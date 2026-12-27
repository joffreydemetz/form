<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Filter;

/**
 * A time of day ('time'): "HH:MM", or null when there is none.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class TimeFilter extends Filter
{
    public string $name = 'time';

    /**
     * See read().
     *
     * @param mixed $value
     */
    public function clean($value): mixed
    {
        return self::read(parent::clean($value));
    }

    /**
     * "HH:MM" from what a time input, a TIME column or a person hands over
     * ("9:30", "09:30", "18:00:00"); null for nothing, or nothing readable
     * ("", "midi", "25:30") — D20: no time is NULL, never 00:00.
     */
    public static function read(mixed $value): ?string
    {
        if (!\is_string($value)) {
            return null;
        }

        if (1 !== \preg_match('/^([0-9]{1,2}):([0-9]{2})(?::[0-9]{2})?$/', \trim($value, self::WHITESPACE), $m)) {
            return null;
        }

        $hours = (int) $m[1];
        $minutes = (int) $m[2];

        if ($hours > 23 || $minutes > 59) {
            return null;
        }

        return \sprintf('%02d:%02d', $hours, $minutes);
    }
}
