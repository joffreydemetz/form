<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

/**
 * A media-library picker: one control that shows the current selection and
 * opens the média manager to change it.
 *
 * The field posts a plain text value — the library-relative path
 * (`folder/file.ext`, no leading slash), comma-joined when several are
 * selected — so nothing about the form flow changes; only the `data-media-*`
 * attributes below, which the admin bundle's `imageSelector` reads to hide the
 * input, hang the trigger + preview off it and open the picker.
 *
 * A readonly or disabled field is rendered as the plain text input on purpose:
 * the selection must stay uneditable there.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Image extends Text
{
    /**
     * No length cap: the value is machine-written by the picker — one library
     * path, or several comma-joined — and Text's 250-char default is both
     * meaningless here and small enough to look like a trap on a full gallery.
     */
    public protected(set) int $maxlength = 0;

    protected string $mediaFolder = '';
    protected bool $multipleSelection = false;
    protected int $maxSelection = 0;
    protected bool $selectionOrdering = false;
    protected string $triggerText = '';

    /** Jail the picker to one library folder; empty opens the whole library. */
    public function setMediaFolder(string $mediaFolder): static
    {
        $this->mediaFolder = $mediaFolder;

        return $this;
    }

    /**
     * Let the user pick several media; the paths are posted comma-joined.
     */
    public function withMultipleSelection(bool $multipleSelection = true): static
    {
        $this->multipleSelection = $multipleSelection;

        return $this;
    }

    /** Cap a multiple selection; 0 leaves it uncapped. */
    public function setMaxSelection(int $maxSelection): static
    {
        $this->maxSelection = $maxSelection;

        return $this;
    }

    /** Let the user drag the selected thumbnails into order. */
    public function withSelectionOrdering(bool $selectionOrdering = true): static
    {
        $this->selectionOrdering = $selectionOrdering;

        return $this;
    }

    /** Override the "Sélectionner un média" wording of the empty state. */
    public function setTriggerText(string $triggerText): static
    {
        $this->triggerText = $triggerText;

        return $this;
    }

    /**
     * Adds the `data-media-*` attributes of the picker; none on a readonly or
     * disabled field, which stays a plain text input.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        if (true === $this->readonly || true === $this->disabled) {
            return $attrs;
        }

        $attrs['data-media-selector'] = 'true';

        if ('' !== $this->mediaFolder) {
            $attrs['data-media-folder'] = $this->mediaFolder;
        }

        if ($this->maxSelection > 0) {
            $attrs['data-media-max-selection'] = (string) $this->maxSelection;
        }

        if (true === $this->multipleSelection) {
            $attrs['data-media-multiple'] = 'true';
        }

        if (true === $this->selectionOrdering) {
            $attrs['data-media-ordering'] = 'true';
        }

        if ('' !== $this->triggerText) {
            $attrs['data-media-trigger-text'] = $this->triggerText;
        }

        return $attrs;
    }
}
