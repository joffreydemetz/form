<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\FormError;
use JDZ\Form\Rule\PatternRule;

/**
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class TimeRule extends PatternRule
{
    public string $name = 'time';
    public string $pattern = '^[0-9]{2}:[0-9]{2}(:[0-9]{2})?$';
    public string $message = 'Invalid time';
    public ?FormError $errorCode = FormError::INVALID_TIME;

    /**
     * The pattern, and a real time: 25:00 matches two digits but is none.
     */
    public function execute(\JDZ\Form\Contract\FieldInterface $field, \JDZ\Form\FormData $data): void
    {
        parent::execute($field, $data);

        if (false === $field->isEmpty() && null === \JDZ\Form\Filter\TimeFilter::read($data->get($field->getName()))) {
            throw new \JDZ\Form\Exception\InvalidException($this->message, $this->errorCode);
        }
    }
}
