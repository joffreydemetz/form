<?php

declare(strict_types=1);

namespace JDZ\Form\Contract;

/**
 * A named group of form rows, rendered as one fieldset, with its own label,
 * description and row order.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface FormFieldsetInterface
{
    /**
     * The fieldset's name: the key it is stored under in the form.
     */
    public function getName(): string;

    /**
     * The id set with setUid(); '' by default.
     */
    public function getUid(): string;

    /**
     * The fieldset's legend; '' for none.
     */
    public function getLabel(): string;

    /**
     * The text rendered under the legend; '' for none.
     */
    public function getDescription(): string;

    /**
     * A unique id for the fieldset; not rendered by the fieldset itself.
     */
    public function setUid(string $uid): static;

    /**
     * The fieldset's legend; '' renders none.
     */
    public function setLabel(string $label): static;

    /**
     * The text rendered under the legend; '' renders none.
     */
    public function setDescription(string $description): static;

    /**
     * The rows, keyed by name, in the order they were added (not their display order).
     *
     * @return array<string, FormRowInterface>
     */
    public function getFormRows(): array;

    /**
     * The row of that name.
     *
     * @throws \JDZ\Form\Exception\FormException when the fieldset has no row of that name
     */
    public function getFormRow(string $fieldName): FormRowInterface;

    /**
     * Adds the row at the end of the fieldset. When a row of that name is already
     * there, it is kept and returned, and the given one is ignored.
     *
     * @return FormRowInterface the row stored under that name
     */
    public function addFormRow(FormRowInterface $field): FormRowInterface;

    /**
     * Whether the fieldset has a row of that name.
     */
    public function hasFormRow(string $key): bool;

    /**
     * Removes the row of that name; an unknown name is ignored.
     */
    public function removeFormRow(string $key): static;

    /**
     * Moves a row to 'first', 'last' or a 1-based position; the other rows keep their order
     * and every row is renumbered 1..n.
     *
     * @param int|string $position 'first' | 'last' | a 1-based position, clamped to the rows
     *
     * @throws \JDZ\Form\Exception\FormException when the fieldset has no row of that name
     */
    public function setFormRowPosition(string $fieldName, int|string $position): static;

    /**
     * Moves a row right after another one; every row is renumbered 1..n.
     *
     * @throws \JDZ\Form\Exception\FormException when either row is not in the fieldset
     */
    public function setFormRowPositionAfter(string $positionFieldName, string $offsetFieldName): static;

    /**
     * Moves a row right before another one; every row is renumbered 1..n.
     *
     * @throws \JDZ\Form\Exception\FormException when either row is not in the fieldset
     */
    public function setFormRowPositionBefore(string $positionFieldName, string $offsetFieldName): static;

    /**
     * The position among the fieldsets; 0 when it has none.
     */
    public function getPosition(): int;

    /**
     * Prepares each row, once the values are filled, and removes the ones that ask for it.
     *
     * @return bool false when no row is left: the form removes the fieldset
     */
    public function onPrepare(): bool;

    /**
     * The fieldset and its rows as its renderer consumes it. Every value is raw: the renderer escapes it.
     *
     * @return array<string, mixed>
     */
    public function toData(): array;
}
