<?php

declare(strict_types=1);

namespace JDZ\Form\Contract;

use JDZ\Form\Field\Checkbox;

/**
 * A row of checkboxes (or radios): a list of Checkbox items posted under the row's name.
 *
 * The row reads the checked values from the data itself; it has no field.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface CheckboxesInterface extends FormRowInterface
{
    /**
     * 'checkbox' or 'radio': the class of the row, and the boxes the template draws.
     */
    public function getBoxes(): string;

    /**
     * Whether the items are stacked (the `vertical` class); false by default.
     */
    public function isVertical(): bool;

    /**
     * The number of columns of a horizontal list; 1 by default.
     */
    public function getNbCols(): int;

    /**
     * The most items that may be checked, as a `data-max-selection` hint; 0 for no limit.
     * Not enforced server side.
     */
    public function getMaxSelection(): int;

    /**
     * The items, in the order they were added.
     *
     * @return list<\JDZ\Form\Field\Checkbox>
     */
    public function getList(): array;

    /**
     * The values checked in the data, as read by onFillValues().
     *
     * @return list<mixed>
     */
    public function getCheckedList(): array;

    /**
     * Whether the disabled items are rendered after the others.
     */
    public function isDisabledAtTheEnd(): bool;

    /**
     * The number of columns of a horizontal list (`data-cols` when more than 1).
     */
    public function setNbCols(int $nbCols = 1): static;

    /**
     * Replaces the items.
     *
     * @param list<\JDZ\Form\Field\Checkbox> $list
     */
    public function setList(array $list = []): static;

    /**
     * The most items that may be checked, as a `data-max-selection` hint for the
     * front end; 0 for no limit. Not enforced server side.
     */
    public function setMaxSelection(int $maxSelection = 0): static;

    /**
     * The message of a required row with nothing checked.
     */
    public function setRequiredErrorMessage(string $message): static;

    /**
     * 'checkbox' or 'radio': the class of the row, and the boxes the template draws.
     */
    public function setBoxes(string $boxes): static;

    /**
     * Disables the items whose value is in the list and enables the others; values
     * are compared as strings.
     *
     * @param list<int|string> $list
     */
    public function areDisabled(array $list = []): static;

    /**
     * Renders the disabled items after the others.
     */
    public function withDisabledAtTheEnd(bool $disabledAtTheEnd = true): static;

    /**
     * Stacks the items (the `vertical` class); the columns and max selection are then not rendered.
     */
    public function withVertical(bool $vertical = true): static;

    /**
     * Adds an item, with the row's prefix and array-name flag.
     */
    public function addItem(Checkbox $item): static;
}
