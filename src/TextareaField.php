<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Contract\MaxlengthInterface;
use JDZ\Form\Field;

/**
 * The base of a <textarea>: its placeholder, size and maxlength. The value is
 * rendered as the content.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class TextareaField extends Field implements MaxlengthInterface
{
    protected string $renderer = 'textarea';
    public protected(set) string $placeholder = '';
    public protected(set) int $maxlength = 0;
    public protected(set) int $cols = 0;
    public protected(set) int $rows = 0;

    /**
     * The `placeholder` attribute; also the static text of an empty field.
     */
    public function setPlaceholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;
        return $this;
    }

    /**
     * The `maxlength` attribute; 0 renders none. Server side, a longer content is cut to that many characters.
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
     * The `cols` attribute; 0 renders none.
     */
    public function setCols(int $cols): static
    {
        $this->cols = $cols;
        return $this;
    }

    /**
     * The `rows` attribute; 0 renders none.
     */
    public function setRows(int $rows): static
    {
        $this->rows = $rows;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `content`: the value, raw.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['content'] = $this->getValue();

        return $data;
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
     * Server side, an over-long content is cut to maxlength (MaxlengthRule),
     * like an input's value.
     */
    public function validate(\JDZ\Form\FormData $data): bool
    {
        if ($this->maxlength > 0 && !isset($this->rules['maxlength'])) {
            $this->rules = ['maxlength' => new \JDZ\Form\Rule\MaxlengthRule('This field exceeds the allowed length')] + $this->rules;
        }

        return parent::validate($data);
    }

    /**
     * Adds `placeholder`, `cols`, `rows` and `maxlength` when set.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        if ('' !== $this->placeholder) {
            $attrs['placeholder'] = $this->placeholder;
        }

        if ($this->cols > 0) {
            $attrs['cols'] = $this->cols;
        }

        if ($this->rows > 0) {
            $attrs['rows'] = $this->rows;
        }

        if ($this->maxlength > 0) {
            $attrs['maxlength'] = $this->maxlength;
        }

        return $attrs;
    }
}
