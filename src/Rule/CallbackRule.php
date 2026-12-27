<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * A rule that hands over to a callable ('condition').
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class CallbackRule extends Rule
{
    public protected(set) string $name = 'condition';
    public protected(set) string $message = 'Condition failed';
    public protected(set) ?FormError $errorCode = FormError::CALLBACK_FAILED;
    public protected(set) \Closure $callback;

    /**
     * Called as callback($field, $data, $message, $errorCode): it throws a
     * RuleException itself when the value fails.
     */
    public function setCallback(callable $callback): static
    {
        $this->callback = $callback(...);
        return $this;
    }

    /**
     * Calls the callback; it must be set.
     *
     * @throws \JDZ\Form\Exception\RuleException when the callback throws one
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        ($this->callback)($field, $data, $this->message, $this->errorCode);
    }
}
