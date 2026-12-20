<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Contract\FieldInterface;

/**
 * A validation rule: it checks a field's value in the data and throws a
 * RuleException when it fails; the field collects it as a FormValidationError.
 *
 * Rules are keyed by $name on a field: one rule per name.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class Rule
{
    public string $name = 'rule';
    public string $message = '';
    public ?FormError $errorCode = null;

    /**
     * @param string|null    $message   the error message; null or '' keeps the rule's default
     * @param FormError|null $errorCode the error code; null keeps the rule's default
     */
    public function __construct(?string $message = null, ?FormError $errorCode = null)
    {
        if ($message) {
            $this->message = $message;
        }
        if ($errorCode) {
            $this->errorCode = $errorCode;
        }
    }

    /**
     * The error message of a failure.
     */
    public function setMessage(string $message): static
    {
        $this->message = $message;
        return $this;
    }

    /**
     * The error code of a failure.
     */
    public function setErrorCode(FormError $errorCode): static
    {
        $this->errorCode = $errorCode;
        return $this;
    }

    /**
     * Checks the field's value, read from the data. A rule may also fix the value
     * (MaxlengthRule cuts it) rather than fail.
     *
     * @throws \JDZ\Form\Exception\RuleException when the value fails the rule
     */
    abstract public function execute(FieldInterface $field, FormData $data): void;
}
