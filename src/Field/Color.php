<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;
use JDZ\Form\FormData;

/**
 * An <input type="color">: "#RRGGBB", cleaned by ColorFilter, checked by ColorRule.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Color extends InputField
{
    public protected(set) string $type = 'color';
    public protected(set) string $pattern = '^#[A-Fa-f0-9]{6}$';
    public protected(set) string $errorMessage = 'Invalid HEX color';

    /**
     * {@inheritDoc}
     *
     * Adds a ColorFilter.
     */
    public function init(): void
    {
        parent::init();

        $this->addFilter(
            new \JDZ\Form\Filter\ColorFilter(),
        );
    }

    /**
     * Keeps a value that matches the field's pattern ("#rrggbb"); any other string,
     * and null, give ''.
     *
     * @param mixed $value a number is read as its text; another type gives ''
     */
    public function setValue(mixed $value): static
    {
        return parent::setValue($this->sanitizeInputValueColor(\is_scalar($value) && !\is_bool($value) ? (string) $value : null));
    }

    /**
     * {@inheritDoc}
     *
     * Adds a ColorRule first, with the field's error message, unless a 'color' rule is set.
     */
    public function validate(FormData $data): bool
    {
        if (!isset($this->rules['color'])) {
            $this->addRule(
                new \JDZ\Form\Rule\ColorRule($this->errorMessage),
            );
        }

        return parent::validate($data);
    }

    /**
     * The value when it matches the field's pattern, else ''.
     */
    protected function sanitizeInputValueColor(?string $value): string
    {
        if ($value) {
            if (!preg_match("/" . $this->pattern . "/", $value)) {
                $value = '';
            }
        } else {
            $value = '';
        }

        return $value;
    }
}
