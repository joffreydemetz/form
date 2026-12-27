<?php

declare(strict_types=1);

namespace JDZ\Form\Contract;

use JDZ\Form\FormData;

/**
 * One row of a form: a label, a tip, the errors of the last validation and the
 * field it wraps (none for a row that only renders, several parts for an Inputgroup).
 *
 * The row's flags (required, disabled, readonly, prefix, array name) are passed
 * down to its field before it is filtered, validated or rendered.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface FormRowInterface
{
    /**
     * The row's name: the key it is stored under in its fieldset or form.
     */
    public function getName(): string;

    /**
     * The template name: 'form.field', 'form.hidden', 'checkboxes', 'inputgroup'…
     * A 'form.hidden' row added to a form without a fieldset name stays out of the fieldsets.
     */
    public function getRenderer(): string;

    /**
     * The row's unique id; '' unless a subclass sets one.
     */
    public function getUid(): string;

    /**
     * The prefix passed to the field's posted name ('' for none).
     */
    public function getPrefix(): string;

    /**
     * The label; also prefixed, in bold, to each error message of the row.
     */
    public function getLabelText(): string;

    /**
     * The help text rendered with the row; '' for none.
     */
    public function getTip(): string;

    /**
     * Whether the label is rendered. Without it, the label text becomes the field's aria-label.
     */
    public function hasLabel(): bool;

    /**
     * Whether the row is required; a required row makes its field required.
     */
    public function isRequired(): bool;

    /**
     * Whether the row is disabled; a disabled row disables its field.
     */
    public function isDisabled(): bool;

    /**
     * Whether the row is readonly; a readonly row makes its field readonly.
     */
    public function isReadonly(): bool;

    /**
     * Whether the row renders its value as text; true after onPrepare() for a disabled row or field.
     */
    public function isStatic(): bool;

    /**
     * Whether the label is rendered above the field (the `label-on-top` class).
     */
    public function isLabelOnTop(): bool;

    /**
     * Whether the field is posted as a list ("[]" added to its name).
     */
    public function hasArrayName(): bool;

    /**
     * Whether a row without a label keeps the label's room (`offsetField` in the data).
     */
    public function hasOffset(): bool;

    /**
     * The errors of the last validation, each prefixed with the label in bold.
     *
     * @return list<\JDZ\Form\FormValidationError>
     */
    public function getErrors(): array;

    /**
     * The fieldset the row was added to; null for a row added to the form directly.
     */
    public function getFieldset(): ?FormFieldsetInterface;

    /**
     * The field the row wraps; null when none is set.
     */
    public function getField(): ?FieldInterface;

    /**
     * The field the row wraps, filled, filtered, validated and rendered through the row.
     */
    public function setField(FieldInterface $field): static;

    /**
     * Passes the value to the row's field (see FieldInterface::setValue()); without a field, does nothing.
     */
    public function setValue(mixed $value): static;

    /**
     * Set by the fieldset when the row is added to it.
     */
    public function setFieldset(FormFieldsetInterface $fieldset): static;

    /**
     * The label; also prefixed, in bold, to each error message of the row.
     */
    public function setLabelText(string $labelText): static;

    /**
     * Wraps the field's posted name: prefix "user" posts "email" as user[email].
     */
    public function setPrefix(string $prefix): static;

    /**
     * The help text rendered with the row; '' for none.
     */
    public function setTip(string $tip): static;

    /**
     * The row's position in its fieldset, 1-based. Prefer setFormRowPosition(),
     * which renumbers the other rows.
     */
    public function setPosition(int $position): static;

    /**
     * The row's position in its fieldset; 0 when it has none (it then comes last).
     */
    public function getPosition(): int;

    /**
     * Moves the row within its fieldset (see FormFieldsetInterface::setFormRowPosition());
     * outside a fieldset, does nothing.
     *
     * @param int|string $position 'first' | 'last' | a 1-based position
     */
    public function setFormRowPosition(int|string $position): static;

    /**
     * Moves the row right after another row of its fieldset; outside a fieldset, does nothing.
     *
     * @throws \JDZ\Form\Exception\FormException when the fieldset has no row of that name
     */
    public function setFormRowPositionAfter(string $offsetFieldName): static;

    /**
     * Moves the row right before another row of its fieldset; outside a fieldset, does nothing.
     *
     * @throws \JDZ\Form\Exception\FormException when the fieldset has no row of that name
     */
    public function setFormRowPositionBefore(string $offsetFieldName): static;

    /**
     * Whether the label is rendered. Without it, the label text becomes the field's aria-label.
     */
    public function withLabel(bool $label = true): static;

    /**
     * A required row makes its field required.
     */
    public function withRequired(bool $required = true): static;

    /**
     * A disabled row disables its field and renders static.
     */
    public function withDisabled(bool $disabled = true): static;

    /**
     * A readonly row makes its field readonly (the `readonly` class); a static
     * readonly row also renders its value as text (`staticValue`).
     */
    public function withReadonly(bool $readonly = true): static;

    /**
     * Renders the label above the field (the `label-on-top` class).
     */
    public function withLabelOnTop(bool $labelOnTop = true): static;

    /**
     * Renders the tip before the field.
     */
    public function withTipOnTop(bool $tipOnTop = true): static;

    /**
     * Renders the value as text; the row stays static through onPrepare().
     */
    public function withStatic(bool $static = true): static;

    /**
     * Posts the field as a list ("[]" added to its name).
     */
    public function withArrayName(bool $arrayName = true): static;

    /**
     * A row without a label keeps the label's room (`offsetField` in the data).
     */
    public function withOffset(bool $offset = true): static;

    /**
     * Called by the form once the values are filled, before rendering.
     *
     * @return bool false to have the row removed from the form
     */
    public function onPrepare(): bool;

    /**
     * Fills the row's field from the data (see FieldInterface::onFillValues()).
     */
    public function onFillValues(FormData $data): void;

    /**
     * Passes the row's flags down to its field, then filters it.
     */
    public function filter(FormData $data): static;

    /**
     * Passes the row's flags down to its field, then validates it. The errors of the
     * run replace those of the previous one, each prefixed with the label in bold.
     *
     * @return bool true when the field is valid (or there is none)
     */
    public function validate(FormData $data): bool;

    /**
     * The row and its field as its renderer consumes it. Every value is raw: the renderer escapes it.
     *
     * @return array<string, mixed>
     */
    public function toData(): array;
}
