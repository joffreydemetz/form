<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\SelectFieldOptgroup;
use JDZ\Form\SelectFieldOption;

/**
 * The base of a <select>: options and optgroups, the selected values, and the
 * "nice" enhanced select of the front end (data-nice-* attributes).
 *
 * The value and the selection are kept together: setValue() sets both. Option
 * values are compared as strings.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class SelectField extends Field
{
    protected string $renderer = 'select';
    public protected(set) bool $multiple = false;
    public protected(set) bool $disabledAtTheEnd = false;
    public protected(set) int $size = 0;
    /** @var list<SelectFieldOption|SelectFieldOptgroup> */
    public protected(set) array $options = [];
    /** @var array<mixed> */
    public protected(set) array $selected = [];

    public protected(set) bool $nice = false;
    public protected(set) bool $niceSearch = false;
    public protected(set) string $nicePlaceholder = '';
    public protected(set) string $niceSearchPlaceholder = '';

    /**
     * {@inheritDoc}
     *
     * The options and optgroups are cloned too, and an optgroup clones its options.
     */
    public function __clone()
    {
        parent::__clone();

        foreach ($this->options as $k => $option) {
            $this->options[$k] = clone $option;
        }
    }

    /**
     * Also sets the selection: the value itself, or for a multiple select its members
     * (a list, or a comma-separated string or a number). null, '' and [] select nothing; "0" is a
     * value. An immutable select keeps both its value and its selection.
     */
    public function setValue(mixed $value): static
    {
        // an immutable select keeps its selection along with its value
        if (true === $this->immutable) {
            return $this;
        }

        $list = [];

        // "0" is a value: only null, '' and [] mean nothing selected
        if (null === $value || '' === $value || [] === $value) {
            $list = [];
        } elseif (true === $this->multiple) {
            $list = \is_array($value) ? $value : explode(',', (string) $value);
        } else {
            $list = [$value];
        }

        $this->selected = $list;

        return parent::setValue($value);
    }

    /**
     * The `size` attribute (visible rows); 0 renders none.
     */
    public function setSize(int $size): static
    {
        $this->size = $size;
        return $this;
    }

    /**
     * The placeholder of the nice select (`data-nice-placeholder`); '' renders none.
     */
    public function setNicePlaceholder(string $nicePlaceholder): static
    {
        $this->nicePlaceholder = $nicePlaceholder;
        return $this;
    }

    /**
     * The placeholder of the nice select's search box (`data-nice-search-placeholder`); '' renders none.
     */
    public function setNiceSearchPlaceholder(string $niceSearchPlaceholder): static
    {
        $this->niceSearchPlaceholder = $niceSearchPlaceholder;
        return $this;
    }

    /**
     * Replaces the options.
     *
     * @param list<SelectFieldOption|SelectFieldOptgroup> $options
     */
    public function setOptions(array $options = []): static
    {
        $this->options = $options;
        return $this;
    }

    /**
     * Adds an option or an optgroup at the end.
     */
    public function addOption(SelectFieldOption|SelectFieldOptgroup $item): static
    {
        $this->options[] = $item;
        return $this;
    }

    /**
     * Whether there is something to choose: a lone placeholder option (value '' or '0')
     * does not count; a lone optgroup does.
     */
    public function hasOptions(): bool
    {
        // a lone placeholder ('' or the legacy '0') is no choice; any other lone
        // option, or a lone optgroup, is
        if (1 === count($this->options)) {
            $only = $this->options[0];

            if ($only instanceof SelectFieldOption && in_array((string) $only->value, ['', '0'], true)) {
                return false;
            }
        }

        return count($this->options) > 0;
    }

    /**
     * The `multiple` attribute: several values may be selected.
     */
    public function withMultiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;
        return $this;
    }

    /**
     * Renders the disabled options after the others; the options inside optgroups keep their place.
     */
    public function withDisabledAtTheEnd(bool $disabledAtTheEnd = true): static
    {
        $this->disabledAtTheEnd = $disabledAtTheEnd;
        return $this;
    }

    /**
     * Turns on the nice select (`data-nice`), with its placeholders.
     *
     * @param bool $niceSearch adds a search box (`data-nice-search`); each option's text
     *                         becomes its searchable text unless it has one
     */
    public function withNice(bool $niceSearch = false, string $nicePlaceholder = 'Choose', string $niceSearchPlaceholder = 'Search'): static
    {
        $this->nice = true;
        $this->niceSearch = $niceSearch;
        $this->setNicePlaceholder($nicePlaceholder);
        $this->setNiceSearchPlaceholder($niceSearchPlaceholder);
        return $this;
    }

    /**
     * Disables the options whose value is in the list and enables the others,
     * optgroups included; values are compared as strings.
     *
     * @param list<int|string> $list
     */
    public function areDisabled(array $list): static
    {
        $list = array_map('strval', $list);

        foreach ($this->options as $item) {
            foreach ($item instanceof SelectFieldOptgroup ? $item->options : [$item] as $option) {
                $option->withDisabled(in_array((string) $option->value, $list, true));
            }
        }
        return $this;
    }

    /**
     * Whether no value is selected.
     */
    public function isEmpty(): bool
    {
        return empty($this->selected);
    }

    /**
     * {@inheritDoc}
     *
     * A multiple select takes a list too.
     */
    protected function takesList(): bool
    {
        return $this->multiple || parent::takesList();
    }

    /**
     * Exact match as strings: '1' is not '01' nor '1.0', and an int from the
     * database matches its string option.
     */
    protected function isSelected(mixed $value): bool
    {
        return in_array((string) $value, array_map('strval', $this->selected), true);
    }

    /**
     * {@inheritDoc}
     *
     * Adds `selected` (the selected values) and `options` (each option's or optgroup's data).
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['selected'] = $this->selected;
        $data['options'] = $this->renderOptions();

        return $data;
    }

    /**
     * The texts of the selected options, comma-separated; '' when none is selected.
     */
    public function toStatic(): string
    {
        return $this->readableValue();
    }

    /**
     * Fills the value and the selection from the data (the default when it has none),
     * and marks the selected options.
     */
    public function onFillValues(FormData $data): void
    {
        parent::onFillValues($data);

        $this->setValue($data->get($this->name));

        foreach ($this->options as $item) {
            if ($item instanceof SelectFieldOptgroup) {
                foreach ($item->options as $option) {
                    $option->withSelected($this->isSelected($option->value));
                }
            } else {
                $item->withSelected($this->isSelected($item->value));
            }
        }
    }

    /**
     * The texts of the selected options, comma-separated, optgroups included.
     */
    protected function readableValue(): string
    {
        $readable = [];

        foreach ($this->options as $item) {
            if ($item instanceof SelectFieldOptgroup) {
                foreach ($item->options as $option) {
                    if ($this->isSelected($option->value)) {
                        $readable[] = $option->text;
                    }
                }
            } else {
                if ($this->isSelected($item->value)) {
                    $readable[] = $item->text;
                }
            }
        }

        return $readable ? implode(', ', $readable) : '';
    }

    /**
     * Each option's or optgroup's data, selected options marked; with the search box,
     * the texts become searchable; disabled options last when asked.
     *
     * @return list<array<string, mixed>>
     */
    protected function renderOptions(): array
    {
        $options = [];
        $disabled = [];
        foreach ($this->options as $item) {
            if ($item instanceof SelectFieldOptgroup) {
                foreach ($item->options as $option) {
                    if (true === $this->niceSearch && !isset($option->searchable)) {
                        $option->setSearchable($option->text);
                    }
                    $option->withSelected($this->isSelected($option->value));
                }
                $options[] = $item->toData();
                continue;
            }

            $item->withSelected($this->isSelected($item->value));
            if (true === $this->niceSearch && null === $item->searchable && '' !== $item->text) {
                $item->setSearchable($item->text);
            }

            if (true === $this->disabledAtTheEnd && true === $item->disabled) {
                $disabled[] = $item->toData();
                continue;
            }

            $options[] = $item->toData();
        }

        if ($disabled) {
            $options = array_merge($options, $disabled);
        }

        return $options;
    }

    /**
     * Adds `size`, `multiple`, and the `data-nice*` attributes of the nice select.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        if ($this->size > 0) {
            $attrs['size'] = $this->size;
        }

        if (true == $this->multiple) {
            $attrs['multiple'] = 'multiple';
        }

        if (true === $this->nice) {
            $attrs['data-nice'] = true;

            if ($this->niceSearch) {
                $attrs['data-nice-search'] = true;

                if ($this->niceSearchPlaceholder) {
                    $attrs['data-nice-search-placeholder'] = $this->niceSearchPlaceholder;
                }
            }

            if ($this->nicePlaceholder) {
                $attrs['data-nice-placeholder'] = $this->nicePlaceholder;
            }
        }

        return $attrs;
    }
}
