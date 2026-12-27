<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;

/**
 * One checkbox (an item of a Checkboxes row): a fixed value, a label, a tip and a
 * checked flag.
 *
 * The field is immutable: setValue() leaves its value alone; setCheckboxValue()
 * sets it and the row checks it.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Checkbox extends InputField
{
    public protected(set) string $type = 'checkbox';
    public protected(set) string $label = '';
    public protected(set) string $tip = '';
    public protected(set) bool $checked = false;
    public protected(set) bool $immutable = true;
    protected string $renderer = 'checkbox';

    /**
     * The checkbox's value; "on" (what a browser posts for a box without a value) when
     * none is set and the box is checked, else null.
     */
    public function getValue(): mixed
    {
        return $this->value ?? ($this->checked ? 'on' : null);
    }

    /**
     * The value posted when the box is checked; sets it even though the field is immutable.
     */
    public function setCheckboxValue(string $value): static
    {
        $this->value = $value;
        return $this;
    }

    /**
     * The text next to the box; also what the row's static text lists.
     */
    public function setCheckboxLabel(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    /**
     * The help text of the box.
     */
    public function setCheckboxTip(string $tip): static
    {
        $this->tip = $tip;
        return $this;
    }

    /**
     * The `checked` attribute; set by the row from the data.
     */
    public function withChecked(bool $checked = true): static
    {
        $this->checked = $checked;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `label` and `tip`.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['label'] = $this->label;
        $data['tip'] = $this->tip;

        return $data;
    }

    /**
     * Adds `checked` when checked.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        if (true === $this->checked) {
            $attrs['checked'] = 'checked';
        }

        return $attrs;
    }
}
