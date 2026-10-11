<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Field;

/**
 * Abstract Textarea field
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class TextareaField extends Field
{
    protected string $renderer = 'textarea';
    public string $placeholder = '';
    public int $maxlength = 0;
    public int $cols = 0;
    public int $rows = 0;

    public function setPlaceholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;
        return $this;
    }

    public function setMaxlength(int $maxlength): static
    {
        $this->maxlength = $maxlength;
        return $this;
    }

    public function setCols(int $cols): static
    {
        $this->cols = $cols;
        return $this;
    }

    public function setRows(int $rows): static
    {
        $this->rows = $rows;
        return $this;
    }

    public function toData(): array
    {
        $data = parent::toData();

        $data['content'] = $this->getValue();

        return $data;
    }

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
