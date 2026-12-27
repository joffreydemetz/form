<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Filter\IntFilter;

/**
 * A decimal number ('decimal'): a number like IntFilter, as a string with a fixed
 * count of decimals and a dot ("3.50").
 *
 * Config: `decimals` (1 by default; a negative count gives none), `float` (true),
 * and IntFilter's `unsigned` (true).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class DecimalFilter extends IntFilter
{
    public string $name = 'decimal';

    /**
     * @param array{decimals?: int, float?: bool, unsigned?: bool} $config
     */
    public function __construct(array $config = [])
    {
        $config = array_merge([
            'decimals' => 1, // Decimal count
            'float' => true,
        ], $config);

        parent::__construct($config);
    }

    /**
     * The number rounded to `decimals`, as a string without thousands separator;
     * null for no value.
     *
     * @param mixed $value
     */
    protected function clean($value): mixed
    {
        $value = parent::clean($value);

        if (null === $value) {
            return null;
        }

        // a negative count would round left of the point since PHP 8.3: no decimal, as on 8.2
        $value = number_format($value, max(0, $this->config->getInt('decimals')), '.', '');

        return $value;
    }
}
