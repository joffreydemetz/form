<?php

declare(strict_types=1);

namespace JDZ\Form\Exception;

use JDZ\Form\FormError;

/**
 * Thrown by a rule when a value fails it; the field turns it into a
 * FormValidationError, with $errorCode (or the rule's).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class RuleException extends FormException
{
    public ?FormError $errorCode = null;

    /**
     * @param string         $message   the error message shown to the user
     * @param FormError|null $errorCode null leaves the code to the rule
     */
    public function __construct(string $message = '', ?FormError $errorCode = null, int $code = 0, ?\Throwable $previous = null)
    {
        $this->errorCode = $errorCode;
        parent::__construct($message, $code, $previous);
    }
}
