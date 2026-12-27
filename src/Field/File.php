<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;

/**
 * An <input type="file">. Only rendered: the upload is not filtered nor checked
 * here, and the form must be multipart.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 * @todo rules for filesize, filetype, mime, etc.
 */
class File extends InputField
{
    public protected(set) string $type = 'file';
    protected string $accept = '';
    protected bool $multiple = false;

    /**
     * The `multiple` attribute: several files.
     */
    public function withMultiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;
        return $this;
    }

    /**
     * The `accept` attribute: the file types offered ("image/*", ".pdf"); '' renders none.
     */
    public function setAccept(string $accept): static
    {
        $this->accept = $accept;
        return $this;
    }

    /**
     * Adds `multiple` and `accept` when set.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        if (true === $this->multiple) {
            $attrs['multiple'] = 'multiple';
        }

        if ('' !== $this->accept) {
            $attrs['accept'] = $this->accept;
        }

        return $attrs;
    }
}
