<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Renderer\Renderable;

/**
 * One <option> of a select: a value, a text, and its selected / disabled flags.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class SelectFieldOption extends Renderable
{
    protected string $renderer = 'option';
    public protected(set) string $value;
    public protected(set) string $text;
    public protected(set) ?string $searchable = null;
    public protected(set) bool $selected;
    public protected(set) bool $disabled;

    /**
     * @param string $value the posted value; '' (or '0') for a placeholder
     */
    public function __construct(string $value = '', string $text = '', bool $selected = false, bool $disabled = false)
    {
        $this->value = $value;
        $this->text = $text;
        $this->selected = $selected;
        $this->disabled = $disabled;
    }

    /**
     * The posted value; '' (or '0') for a placeholder.
     */
    public function setValue(string $value): static
    {
        $this->value = $value;
        return $this;
    }

    /**
     * Set by the select from its value when it is filled and rendered.
     */
    public function withSelected(bool $selected = true): static
    {
        $this->selected = $selected;
        return $this;
    }

    /**
     * The `disabled` attribute.
     */
    public function withDisabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;
        return $this;
    }

    /**
     * The option's text, rendered as given: the renderer escapes it.
     */
    public function setText(string $text): static
    {
        $this->text = $text;
        return $this;
    }

    /**
     * The text the nice select searches (`data-display`); '' renders none.
     */
    public function setSearchable(string $searchable): static
    {
        $this->searchable = $searchable;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `selected`, `disabled` and `text`.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['selected'] = $this->selected;
        $data['disabled'] = $this->disabled;
        $data['text'] = $this->text;

        return $data;
    }

    /**
     * Adds `data-display` (the searchable text, removed when there is none), `value`,
     * and `selected` and `disabled` when set.
     */
    protected function renderAttrs(): array
    {
        if ($this->searchable) {
            $this->addDataAttr('display', $this->searchable);
        } else {
            $this->removeDataAttr('display');
        }

        $attrs = parent::renderAttrs();

        $attrs['value'] = $this->value;

        if (true === $this->selected) {
            $attrs['selected'] = 'selected';
        }

        if (true === $this->disabled) {
            $attrs['disabled'] = 'disabled';
        }

        return $attrs;
    }
}
