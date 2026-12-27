<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\FormError;
use JDZ\Form\Rule\PatternRule;

/**
 * A time of day ('time'): "HH:MM" or "HH:MM:SS", hours 00-23, minutes 00-59.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class TimeRule extends PatternRule
{
    public protected(set) string $name = 'time';
    public protected(set) string $pattern = '^[0-9]{2}:[0-9]{2}(:[0-9]{2})?$';
    public protected(set) string $message = 'Invalid time';
    public protected(set) ?FormError $errorCode = FormError::INVALID_TIME;

    /**
     * The pattern, and a real time: 25:00 matches two digits but is none.
     *
     * @throws \JDZ\Form\Exception\InvalidException when the value is not a time
     */
    public function execute(\JDZ\Form\Contract\FieldInterface $field, \JDZ\Form\FormData $data): void
    {
        parent::execute($field, $data);

        if (false === $field->isEmpty() && null === \JDZ\Form\Filter\TimeFilter::read($data->get($field->getName()))) {
            throw new \JDZ\Form\Exception\InvalidException($this->message, $this->errorCode);
        }
    }
}
