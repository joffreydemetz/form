<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Utils\Data;

/**
 * The values a form is filled from, filtered and validated against: the
 * submitted request, or a stored record. Dot paths reach nested values.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class FormData extends Data
{
    /**
     * @param array<string, mixed> $properties the initial values
     */
    public function __construct(array $properties = [])
    {
        if ($properties) {
            $this->sets($properties);
        }
    }

    /**
     * Every value, as an object (a stdClass) or as an array.
     */
    public function getProperties(bool $object = true): object|array
    {
        $data = $this->all();
        if (true === $object) {
            $data = (object) $data;
        }
        return $data;
    }

    /**
     * Every value, as an array.
     *
     * @return array<string, mixed>
     */
    public function export(): array
    {
        return $this->all();
    }
}
