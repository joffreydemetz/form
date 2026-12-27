<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Utils\Data;

/**
 * A filter: it cleans a field's value in the data and sets it on the field.
 * This base one only trims strings ('raw').
 *
 * Filters are keyed by $name on a field: one filter per name.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Filter
{
    /**
     * What trim() strips, form feed included: PHP 8.6 strips "\f" by default,
     * the explicit list gives PHP 8.2 to 8.5 the same result.
     */
    protected const string WHITESPACE = " \n\r\t\v\0\f";

    public protected(set) string $name = 'raw';
    public protected(set) Data $config;

    /**
     * @param array<string, mixed> $config the filter's options (see each filter)
     */
    public function __construct(array $config = [])
    {
        $this->config = new Data();
        if ($config) {
            $this->config->sets($config);
        }
    }

    /**
     * Cleans the field's value read from the data (a list member by member), then
     * sets it on the field and writes it back to the data.
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        $value = $data->get($field->getName());

        if (is_array($value)) {
            foreach ($value as $k => &$v) {
                $v = $this->clean($v);
            }
        } else {
            $value = $this->clean($value);
        }

        $field->setValue($value);
        $data->set($field->getName(), $value);
    }

    /**
     * A copy has its own config.
     */
    public function __clone()
    {
        $this->config = clone $this->config;
    }

    /**
     * The key the filter is stored under on a field.
     */
    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Trims a non-empty string, form feed included, and each string of a list;
     * numbers, booleans, null and "0" are kept as they are.
     */
    protected function clean(mixed $value): mixed
    {
        if ($value) {
            if (is_array($value)) {
                foreach ($value as &$v) {
                    $v = $this->clean($v);
                }
            } elseif (\is_string($value)) {
                // a number or a boolean set by code is kept as it is
                $value = trim($value, self::WHITESPACE);
            }
        }
        return $value;
    }
}
