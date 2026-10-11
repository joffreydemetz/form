<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\Filter\TimeFilter;
use JDZ\Form\InputField;

/**
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Time extends InputField
{
    public string $type = 'time';
    public string $pattern = '[0-9]{2}:[0-9]{2}';
    public string $min = '';
    public string $max = '';

    public function init(): void
    {
        parent::init();

        $this->addFilter(
            new \JDZ\Form\Filter\TimeFilter()
        );
    }

    /**
     * "HH:MM", or null when there is no readable time (D20).
     */
    public function setValue($value): static
    {
        return parent::setValue(TimeFilter::read(\is_string($value) ? $value : null));
    }

    public function validate(\JDZ\Form\FormData $data): bool
    {
        if (!isset($this->rules['time'])) {
            $this->addRule(new \JDZ\Form\Rule\TimeRule());
        }

        return parent::validate($data);
    }

    public function toStatic(): string
    {
        return $this->readableValue();
    }

    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        $attrs['value'] = $this->readableValue();

        if (null !== ($min = TimeFilter::read($this->min))) {
            $attrs['min'] = $min;
        }

        if (null !== ($max = TimeFilter::read($this->max))) {
            $attrs['max'] = $max;
        }

        return $attrs;
    }

    protected function readableValue(): string
    {
        return TimeFilter::read($this->value) ?? '';
    }
}