<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;

/**
 * An <input type="hidden">.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Hidden extends InputField
{
    public protected(set) string $type = 'hidden';

    /**
     * {@inheritDoc}
     *
     * Clears the placeholder, pattern, autocomplete, maxlength, required and readonly
     * flags (for good: the field keeps them cleared), and adds `hidden`.
     */
    public function toData(): array
    {
        $this->placeholder = '';
        $this->pattern = '';
        $this->autocomplete = '';
        $this->maxlength = 0;
        $this->required = false;
        $this->readonly = false;

        $data = parent::toData();

        $data['hidden'] = true;

        return $data;
    }
}
