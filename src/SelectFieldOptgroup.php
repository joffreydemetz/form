<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Renderer\Renderable;

/**
 * An <optgroup> of a select: a label and its options.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class SelectFieldOptgroup extends Renderable
{
    protected string $renderer = 'optgroup';
    public protected(set) string $label;
    public protected(set) bool $disabled;
    /** @var list<SelectFieldOption> */
    public protected(set) array $options = [];

    /**
     * @param string $label the group's `label` attribute; '' renders none
     */
    public function __construct(string $label = '', bool $disabled = false)
    {
        $this->label = $label;
        $this->disabled = $disabled;
    }

    /**
     * A clone has its own options.
     */
    public function __clone()
    {
        foreach ($this->options as $k => $option) {
            $this->options[$k] = clone $option;
        }
    }

    /**
     * Replaces the options.
     *
     * @param list<SelectFieldOption> $options
     */
    public function setOptions(array $options = []): static
    {
        $this->options = $options;
        return $this;
    }

    /**
     * The `disabled` attribute of the group; its options keep their own flag.
     */
    public function withDisabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `label` and `options` (each option's data).
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['label'] = $this->label;

        $options = [];
        foreach ($this->options as $option) {
            $options[] = $option->toData();
        }

        $data['options'] = $options;

        return $data;
    }

    /**
     * Adds `label` when set, and `disabled`.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        if ('' !== $this->label) {
            $attrs['label'] = $this->label;
        }

        if (true === $this->disabled) {
            $attrs['disabled'] = 'disabled';
        }

        return $attrs;
    }
}
