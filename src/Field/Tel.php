<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\FormData;
use JDZ\Form\InputField;

/**
 * An <input type="tel">: digits and + . - ( ), 7 to 15 of them. Cleaned by
 * TelFilter, checked by TelRule on the field's pattern.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Tel extends InputField
{
    public protected(set) string $type = 'tel';
    public protected(set) string $autocomplete = 'tel';
    // what TelFilter keeps and TelRule accepts: + and brackets too (international numbers)
    public protected(set) string $pattern = '^[0-9\+\.\-\(\)]{7,15}?$';
    public protected(set) string $errorMessage = 'Invalid phone number';
    public protected(set) int $maxlength = 15;

    /**
     * {@inheritDoc}
     *
     * Adds a TelFilter.
     */
    public function init(): void
    {
        parent::init();

        $this->addFilter(
            new \JDZ\Form\Filter\TelFilter(),
        );

        /* @TODO LOAD pattern with i18nPhone */
    }

    /**
     * {@inheritDoc}
     *
     * Adds a TelRule first, on the field's pattern and with its error message, unless
     * a 'tel' rule is set.
     */
    public function validate(FormData $data): bool
    {
        if (!isset($this->rules['tel'])) {
            $rule = new \JDZ\Form\Rule\TelRule($this->errorMessage);
            $rule->setPattern($this->pattern);
            $this->addRule($rule);
        }

        return parent::validate($data);
    }
}
