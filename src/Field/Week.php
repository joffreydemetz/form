<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\Field\Date;

/**
 * An <input type="week">: the browser posts an ISO week (2024-W24), the value is
 * stored as that week's Monday (2024-06-10). Weeks render in the ISO year
 * (30 December 2024 is 2025-W01).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Week extends Date
{
    public protected(set) string $type = 'week';
    public protected(set) string $pattern = '[0-9]{4}-W[0-9]{2}';
    protected string $formatOutput = 'o-\WW';
    protected string $formatReadable = 'o \W-W';

    /**
     * Reads "2024-W24", what the input posts, as that ISO week's Monday.
     */
    protected function sanitizeInputValueDate(?string $value): ?string
    {
        if ($value && preg_match('/^(\d{4})-W(\d{2})$/', $value, $m)) {
            $value = (new \DateTimeImmutable())->setISODate((int) $m[1], (int) $m[2])->format('Y-m-d');
        }

        return parent::sanitizeInputValueDate($value);
    }
}
