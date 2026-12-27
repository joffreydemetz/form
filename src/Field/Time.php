<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\Filter\TimeFilter;
use JDZ\Form\InputField;

/**
 * An <input type="time">: the value is "HH:MM", or null when there is none.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Time extends InputField
{
    public protected(set) string $type = 'time';
    public protected(set) string $pattern = '[0-9]{2}:[0-9]{2}';
    public protected(set) string $min = '';
    public protected(set) string $max = '';

    /**
     * {@inheritDoc}
     *
     * Adds a TimeFilter.
     */
    public function init(): void
    {
        parent::init();

        $this->addFilter(
            new \JDZ\Form\Filter\TimeFilter(),
        );
    }

    /**
     * The earliest time ("09:00"), rendered as the `min` attribute; the server does not check it.
     */
    public function setMin(string $min): static
    {
        $this->min = $min;
        return $this;
    }

    /**
     * The latest time ("09:00"), rendered as the `max` attribute; the server does not check it.
     */
    public function setMax(string $max): static
    {
        $this->max = $max;
        return $this;
    }

    /**
     * "HH:MM", or null when there is no readable time (D20).
     *
     * @param mixed $value a string such as "9:30", "09:30" or "18:00:00"; any other type stores null
     */
    public function setValue(mixed $value): static
    {
        return parent::setValue(TimeFilter::read(\is_string($value) ? $value : null));
    }

    /**
     * {@inheritDoc}
     *
     * Adds a TimeRule first, unless a 'time' rule is set.
     */
    public function validate(\JDZ\Form\FormData $data): bool
    {
        if (!isset($this->rules['time'])) {
            $this->addRule(new \JDZ\Form\Rule\TimeRule());
        }

        return parent::validate($data);
    }

    /**
     * The time as "HH:MM"; '' when there is none.
     */
    public function toStatic(): string
    {
        return $this->readableValue();
    }

    /**
     * Renders `value`, and `min` and `max` when they read as a time, as "HH:MM".
     */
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

    /**
     * The value as "HH:MM"; '' when it is no time.
     */
    protected function readableValue(): string
    {
        return TimeFilter::read($this->value) ?? '';
    }
}
