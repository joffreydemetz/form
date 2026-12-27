<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\Field\Date;

/**
 * An <input type="month">: the browser posts 2024-06, the value is stored as the
 * month's first day (2024-06-01), a date like the other date fields.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Month extends Date
{
    public protected(set) string $type = 'month';
    public protected(set) string $pattern = '[0-9]{4}-[0-9]{2}';
    protected string $formatOutput = 'Y-m';
    protected string $formatReadable = 'm/Y';

    /**
     * Reads "2024-06", what the input posts, as the month's first day.
     */
    protected function sanitizeInputValueDate(?string $value): ?string
    {
        if ($value && preg_match('/^(\d{4})-(\d{2})$/', $value, $m)) {
            $value = $m[1] . '-' . $m[2] . '-01';
        }

        return parent::sanitizeInputValueDate($value);
    }
}
