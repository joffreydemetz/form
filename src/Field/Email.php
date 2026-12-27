<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\FormData;
use JDZ\Form\InputField;

/**
 * An <input type="email">, cleaned by EmailFilter and checked by EmailRule.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Email extends InputField
{
    public protected(set) string $type = 'email';
    public protected(set) string $autocomplete = 'email';
    public protected(set) string $placeholder = '';
    public protected(set) string $errorMessage = 'Invalid email address';

    /**
     * {@inheritDoc}
     *
     * Adds an EmailFilter.
     */
    public function init(): void
    {
        parent::init();

        $this->addFilter(
            new \JDZ\Form\Filter\EmailFilter(),
        );
    }

    /**
     * {@inheritDoc}
     *
     * Adds an EmailRule first, with the field's error message, unless an 'email' rule
     * is set or withNoCheck() was called.
     */
    public function validate(FormData $data): bool
    {
        if (false === $this->noCheck && !isset($this->rules['email'])) {
            $rule = new \JDZ\Form\Rule\EmailRule($this->errorMessage);
            $this->addRule($rule);
        }

        return parent::validate($data);
    }
}
