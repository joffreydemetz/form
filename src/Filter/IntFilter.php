<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Filter;

/**
 * A number ('int'): an int, or a float with `float`; made positive with `unsigned`.
 *
 * Config: `unsigned` (true by default), `float` (false).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class IntFilter extends Filter
{
    public string $name = 'int';

    /**
     * @param array{unsigned?: bool, float?: bool} $config
     */
    public function __construct(array $config = [])
    {
        $config = array_merge([
            'unsigned' => true,
            'float' => false,
        ], $config);

        parent::__construct($config);
    }

    /**
     * Makes the number positive (its absolute value).
     */
    public function withUnsigned(bool $unsigned = true): static
    {
        $this->config->set('unsigned', $unsigned);
        return $this;
    }

    /**
     * Casts to float instead of int.
     */
    public function withFloat(bool $float = true): static
    {
        $this->config->set('float', $float);
        return $this;
    }

    /**
     * The value cast to int (or float), its absolute value when unsigned; null for
     * no value (null, '' or a blank string). A non-numeric string gives 0.
     *
     * @param mixed $value
     */
    protected function clean($value): mixed
    {
        $value = parent::clean($value);

        // an empty submission is no number (D19: a required Number must see it empty)
        if (null === $value || '' === $value) {
            return null;
        }

        if ($this->config->getBool('float')) {
            $value = (float) $value;
        } else {
            $value = (int) $value;
        }

        if ($this->config->getBool('unsigned')) {
            $value = abs($value);
        }

        return $value;
    }
}
