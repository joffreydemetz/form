<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Contract\FormFieldsetInterface;
use JDZ\Form\Contract\FormRowInterface;
use JDZ\Form\Exception\FormException;
use JDZ\Renderer\Element;

/**
 * A named group of rows, rendered by the `form.fieldset` template with its legend
 * and description.
 *
 * Each row added gets the next position; the moves renumber every row 1..n, so
 * the display order is always the position order.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class FormFieldset extends Element implements FormFieldsetInterface
{
    protected string $renderer = 'form.fieldset';

    protected string $uid = '';
    protected string $label = '';
    protected string $description = '';
    /** @var array<string, FormRowInterface> */
    protected array $formRows = [];
    protected int $currentFieldPosition = 0;

    /**
     * @param string $name the key it is stored under in the form; rendered with its dots turned into dashes
     */
    public function __construct(string $name)
    {
        $this->setName($name);
    }

    /**
     * {@inheritDoc}
     */
    public function getUid(): string
    {
        return $this->uid;
    }

    /**
     * {@inheritDoc}
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * {@inheritDoc}
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * {@inheritDoc}
     */
    public function getFormRows(): array
    {
        return $this->formRows;
    }

    /**
     * {@inheritDoc}
     */
    public function setUid(string $uid): static
    {
        $this->uid = $uid;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setLabel(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function getFormRow(string $name): FormRowInterface
    {
        if (!isset($this->formRows[$name])) {
            throw new FormException('Field ' . $this->getName() . '.' . $name . ' not found in Fieldset ' . $this->getName());
        }

        return $this->formRows[$name];
    }

    /**
     * {@inheritDoc}
     *
     * A new row is attached to the fieldset and gets the next position.
     */
    public function addFormRow(FormRowInterface $field): FormRowInterface
    {
        $name = $field->getName();
        if (!isset($this->formRows[$name])) {
            $field->setFieldset($this);
            $field->setPosition(++$this->currentFieldPosition);
            $this->formRows[$name] = $field;
        }

        return $this->formRows[$name];
    }

    /**
     * {@inheritDoc}
     */
    public function hasFormRow(string $name): bool
    {
        return isset($this->formRows[$name]);
    }

    /**
     * {@inheritDoc}
     */
    public function removeFormRow(string $name): static
    {
        if (isset($this->formRows[$name])) {
            unset($this->formRows[$name]);
        }
        return $this;
    }

    /**
     * Prepares every row and drops those whose onPrepare() returns false.
     *
     * @return bool false when no row is left: the form then removes the fieldset
     */
    public function onPrepare(): bool
    {
        foreach ($this->formRows as $field) {
            if (false === $field->onPrepare()) {
                $this->removeFormRow($field->getName());
            }
        }

        return count($this->formRows) > 0;
    }

    /**
     * The fieldset as its renderer consumes it: `renderer`, `attrs`, `name` (dots
     * turned into dashes), and `label`, `description` and `fields` (the rows' data,
     * keyed by name, in display order) when there are some.
     *
     * @return array<string, mixed>
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['name'] = str_replace('.', '-', $this->getName());

        if ('' !== $this->label) {
            $data['label'] = $this->label;
        }

        if ('' !== $this->description) {
            $data['description'] = $this->description;
        }

        if ($this->formRows) {
            $data['fields'] = $this->renderFields();
        }

        return $data;
    }

    /**
     * Put the listed rows first, in that order; the others follow in their
     * current order. Every row is renumbered 1..n.
     *
     * @param list<string> $fieldNames
     *
     * @throws FormException when a listed row is not in the fieldset
     */
    public function setFormRowPositions(array $fieldNames): static
    {
        $listed = [];
        foreach ($fieldNames as $name) {
            $listed[] = $this->getFormRow($name)->getName();
        }
        $listed = array_values(array_unique($listed));

        $this->renumber(array_merge($listed, array_values(array_diff($this->orderedNames(), $listed))));

        return $this;
    }

    /**
     * Move a row to 'first', 'last' or a final position (1-based; the direction
     * is kept for compatibility, a number is where the row ends up). Every row
     * is renumbered 1..n, so no two rows ever share a position.
     *
     * @param int|string $position 'first' | 'last' | a 1-based position, clamped to the rows
     *
     * @throws FormException when the fieldset has no row of that name
     */
    public function setFormRowPosition(string $positionFieldName, int|string $position): static
    {
        $moved = $this->getFormRow($positionFieldName)->getName();
        $others = array_values(array_filter($this->orderedNames(), fn($name) => $name !== $moved));

        if ('first' === $position) {
            $index = 0;
        } elseif ('last' === $position) {
            $index = count($others);
        } else {
            $index = max(0, min(count($others), (int) $position - 1));
        }

        array_splice($others, $index, 0, [$moved]);
        $this->renumber($others);

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setFormRowPositionAfter(string $positionFieldName, string $offsetFieldName): static
    {
        return $this->moveNextTo($positionFieldName, $offsetFieldName, 1);
    }

    /**
     * {@inheritDoc}
     */
    public function setFormRowPositionBefore(string $positionFieldName, string $offsetFieldName): static
    {
        return $this->moveNextTo($positionFieldName, $offsetFieldName, 0);
    }

    /**
     * Splice a row right before (shift 0) or after (shift 1) another one, by name:
     * numeric positions can't express it in both directions. A row moved next to
     * itself stays where it is.
     *
     * @param int $shift 0 | 1
     *
     * @throws FormException when either row is not in the fieldset
     */
    protected function moveNextTo(string $movedName, string $offsetName, int $shift): static
    {
        $moved = $this->getFormRow($movedName)->getName();
        $offset = $this->getFormRow($offsetName)->getName();

        if ($moved === $offset) {
            return $this;
        }

        $others = array_values(array_filter($this->orderedNames(), fn($name) => $name !== $moved));
        array_splice($others, array_search($offset, $others, true) + $shift, 0, [$moved]);
        $this->renumber($others);

        return $this;
    }

    /**
     * Adds the `form-fieldset` class and `data-name`.
     */
    protected function renderAttrs(): array
    {
        array_unshift($this->styles, 'form-fieldset');

        $this->addDataAttr('name', $this->getName());

        $attrs = parent::renderAttrs();

        return $attrs;
    }

    /**
     * The rows' renderer data, keyed by name, in display order.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function renderFields(): array
    {
        $namedFields = [];
        foreach ($this->orderedNames() as $name) {
            $namedFields[$name] = $this->formRows[$name]->toData();
        }

        return $namedFields;
    }

    /**
     * Row names in display order: by position (ties keep their insertion order),
     * rows without a position last.
     *
     * @return list<string>
     */
    protected function orderedNames(): array
    {
        $positioned = [];
        $unpositioned = [];
        foreach ($this->formRows as $name => $row) {
            $name = (string) $name; // a row named "12" is keyed 12
            if (0 === $row->getPosition()) {
                $unpositioned[] = $name;
            } else {
                $positioned[] = $name;
            }
        }

        usort($positioned, fn($a, $b) => $this->formRows[$a]->getPosition() <=> $this->formRows[$b]->getPosition());

        return array_merge($positioned, $unpositioned);
    }

    /**
     * Gives the named rows the positions 1..n, in the order given.
     *
     * @param list<string> $names
     */
    protected function renumber(array $names): void
    {
        $this->currentFieldPosition = 0;
        foreach ($names as $name) {
            $this->formRows[$name]->setPosition(++$this->currentFieldPosition);
        }
    }
}
