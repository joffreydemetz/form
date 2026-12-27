<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\Field\Date;

/**
 * A year, as an <input type="number">: stored, rendered and shown as "YYYY".
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Year extends Date
{
    public protected(set) string $type = 'number';
    public protected(set) string $pattern = '[0-9]{4}';

    protected string $formatInput = 'Y';
    protected string $formatOutput = 'Y';
    protected string $formatReadable = 'Y';
}
