<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * A honeypot ('bot'): the field, hidden from people, must stay empty.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class BotRule extends Rule
{
    public protected(set) string $name = 'bot';
    public protected(set) string $message = 'No bots allowed';
    public protected(set) ?FormError $errorCode = FormError::BOT_DETECTED;

    /**
     * @throws InvalidException when the field has a value (FormError::BOT_DETECTED)
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if (false === $field->isEmpty()) {
            throw new InvalidException($this->message, $this->errorCode);
        }
    }
}
