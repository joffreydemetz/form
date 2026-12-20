<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Filter\StringFilter;
use JDZ\Form\FormData;

/**
 * A filter that hands over to a callable, the `callback` config option.
 *
 * Each instance gets its own name ('callback#<id>'), so several can sit on one field.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class CallbackFilter extends StringFilter
{
    /**
     * @param array{callback?: callable} $config `callback` is required by execute() and clean()
     */
    public function __construct(array $config = [])
    {
        parent::__construct($config);

        // one name per instance: a field keeps one filter per name, and several
        // callbacks may sit on one field
        $this->name = 'callback#' . \spl_object_id($this);
    }

    /**
     * Calls the callback with the field and the data: it reads, cleans and sets the
     * value itself (nothing is set for it).
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        $callback = $this->config->get('callback');
        $callback($field, $data);
    }

    /**
     * Cleans the value like a string, then returns what the callback makes of it
     * (called with the cleaned value only).
     *
     * @param mixed $value
     */
    public function clean($value): mixed
    {
        $value = parent::clean($value);

        $callback = $this->config->get('callback');
        return $callback($value);
    }
}
