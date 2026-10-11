<?php
declare(strict_types=1);

namespace JDZ\Form\Filter;

use Carbon\Carbon;
use JDZ\Form\Filter;

/**
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class DateFilter extends Filter
{
    public string $name = 'date';

    /**
     * A date field reads what its own input posts (a month "2024-06", a week
     * "2024-W23", a datetime-local "2024-06-15T10:30") and stores its own
     * format: the field converts, the configured format is for other fields.
     */
    public function execute(\JDZ\Form\Contract\FieldInterface $field, \JDZ\Form\FormData $data): void
    {
        if (!$field instanceof \JDZ\Form\Field\Date) {
            parent::execute($field, $data);
            return;
        }

        $value = $data->get($field->getName());
        $value = \is_string($value) ? $this->fromDatetimeLocal(\trim($value)) : '';

        $field->setValue($value);
        $data->set($field->getName(), $field->getValue());
    }

    private function fromDatetimeLocal(string $value): string
    {
        return (string)\preg_replace("/^([0-9]{4}-[0-9]{2}-[0-9]{2})T([0-9]{2}:[0-9]{2})$/", "$1 $2:00", $value);
    }

    public function clean($value): mixed
    {
        if (!$value) {
            return '';
        }

        $value = preg_replace("/^([0-9]{4}-[0-9]{2}-[0-9]{2})T([0-9]{2}:[0-9]{2})$/", "$1 $2:00", $value);

        if (preg_match("/^(0000-00-00|1000-01-01).*$/", $value)) {
            return '';
        }

        try {
            $test = Carbon::createFromFormat($this->config->get('format'), $value);
        } catch (\InvalidArgumentException $e) {
            return '';
        }

        if (false === $test) {
            return '';
        }

        return $test->format($this->config->get('format'));
    }
}
