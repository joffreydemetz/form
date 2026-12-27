<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Contract\MaxlengthInterface;
use JDZ\Form\Field;
use JDZ\Form\FormData;
use JDZ\Form\Rule\MaxlengthRule;

/**
 * The base of an <input>: its type, placeholder, pattern and maxlength.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class InputField extends Field implements MaxlengthInterface
{
    public protected(set) string $type = 'text';
    public protected(set) string $placeholder = '';
    public protected(set) string $pattern = '';
    public protected(set) int $maxlength = 0;

    /**
     * Server side, an over-long value is cut to maxlength (MaxlengthRule).
     * A field whose value must never be altered (a password) turns this off.
     */
    protected bool $truncatesToMaxlength = true;
    protected string $renderer = 'input';

    /**
     * The `placeholder` attribute; also the static text of an empty field.
     */
    public function setPlaceholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;
        return $this;
    }

    /**
     * The `pattern` attribute. Checked server side only by the types that build a
     * rule from it (Tel, Color, Password).
     */
    public function setPattern(string $pattern): static
    {
        $this->pattern = $pattern;
        return $this;
    }

    /**
     * The `maxlength` attribute; 0 renders none. Server side, a longer value is cut
     * to that many characters, unless the type opts out (a Password).
     */
    public function setMaxlength(int $maxlength): static
    {
        $this->maxlength = $maxlength;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function getMaxlength(): int
    {
        return $this->maxlength;
    }

    /**
     * {@inheritDoc}
     *
     * With a maxlength, a MaxlengthRule runs first: it cuts the value, it never fails.
     */
    public function validate(FormData $data): bool
    {
        if ($this->truncatesToMaxlength && $this->maxlength > 0 && !isset($this->rules['maxlength'])) {
            // keyed by its name, so the isset() above sees it on the next call
            $this->rules = ['maxlength' => new MaxlengthRule('This field exceeds the allowed length')] + $this->rules;
        }
        return parent::validate($data);
    }

    /**
     * The value as text, or the placeholder when there is none.
     */
    public function toStatic(): string
    {
        $value = parent::toStatic();
        if ('' === $value && $this->placeholder) {
            $value = $this->placeholder;
        }
        return $value;
    }

    /**
     * Adds `type`, `value` (raw; '' for null), and `placeholder`, `pattern` and `maxlength` when set.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        $attrs['type'] = $this->type;
        // raw: the renderer escapes every attribute, once (D18)
        $attrs['value'] = \is_array($this->value) ? implode(',', $this->value) : (string) ($this->value ?? '');

        if ('' !== $this->placeholder) {
            $attrs['placeholder'] = $this->placeholder;
        }

        if ('' !== $this->pattern) {
            $attrs['pattern'] = $this->pattern;
        }

        if ($this->maxlength > 0) {
            $attrs['maxlength'] = $this->maxlength;
        }

        return $attrs;
    }
}
