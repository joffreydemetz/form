<?php

declare(strict_types=1);

namespace JDZ\Form\FormRow;

use JDZ\Form\Contract\CheckboxesInterface;
use JDZ\Form\Field\Checkbox;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\FormRow;
use JDZ\Form\FormValidationError;

/**
 * A row of checkboxes (or radios): Checkbox items posted under the row's name,
 * as a list by default (array name on).
 *
 * The row has no field: it reads the checked values from the data itself. It is
 * not filtered, and its validation only checks that a required row has something
 * checked.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Checkboxes extends FormRow implements CheckboxesInterface
{
    protected string $renderer = 'checkboxes';
    protected string $boxes = 'checkbox';
    protected bool $vertical = false;
    protected bool $arrayName = true;
    protected bool $disabledAtTheEnd = false;
    protected int $nbCols = 1;
    protected int $maxSelection = 0;
    /** @var list<Checkbox> */
    protected array $list = [];
    /** @var list<mixed> */
    protected array $checkedList = [];
    protected string $requiredErrorMessage = 'This field is required';

    /**
     * {@inheritDoc}
     */
    public function getBoxes(): string
    {
        return $this->boxes;
    }

    /**
     * {@inheritDoc}
     */
    public function setBoxes(string $boxes): static
    {
        $this->boxes = $boxes;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function isVertical(): bool
    {
        return $this->vertical;
    }

    /**
     * {@inheritDoc}
     */
    public function getNbCols(): int
    {
        return $this->nbCols;
    }

    /**
     * {@inheritDoc}
     */
    public function getMaxSelection(): int
    {
        return $this->maxSelection;
    }

    /**
     * {@inheritDoc}
     */
    public function getList(): array
    {
        return $this->list;
    }

    /**
     * {@inheritDoc}
     */
    public function getCheckedList(): array
    {
        return $this->checkedList;
    }

    /**
     * {@inheritDoc}
     */
    public function isDisabledAtTheEnd(): bool
    {
        return $this->disabledAtTheEnd;
    }

    /**
     * {@inheritDoc}
     */
    public function setNbCols(int $nbCols = 1): static
    {
        $this->nbCols = $nbCols;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setList(array $list = []): static
    {
        $this->list = $list;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setRequiredErrorMessage(string $message): static
    {
        $this->requiredErrorMessage = $message;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setMaxSelection(int $maxSelection = 0): static
    {
        $this->maxSelection = $maxSelection;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function areDisabled(array $list = []): static
    {
        foreach ($this->list as $item) {
            $item->withDisabled(in_array((string) $item->getValue(), array_map('strval', $list), true));
        }
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withDisabledAtTheEnd(bool $disabledAtTheEnd = true): static
    {
        $this->disabledAtTheEnd = $disabledAtTheEnd;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withVertical(bool $vertical = true): static
    {
        $this->vertical = $vertical;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function addItem(Checkbox $item): static
    {
        $item
            ->setPrefix($this->prefix)
            ->withArrayName($this->arrayName);

        $this->list[] = $item;
        return $this;
    }

    /**
     * Reads the checked values from the data (a list, or a comma-separated string or
     * a number; null, '' and [] check nothing, "0" is a value) and checks the matching items,
     * compared as strings. Without the array name, only the first value is kept.
     */
    public function onFillValues(FormData $data): void
    {
        $checked = $data->get($this->getName());

        // a list of values, never of lists, whatever a visitor posts
        if (is_array($checked)) {
            $checked = array_filter($checked, static fn(mixed $member): bool => !is_array($member));
            $data->set($this->getName(), $checked);
        }

        // "0" is a value (a Boolean's No): only null, '' and [] mean nothing checked
        if (null === $checked || '' === $checked || [] === $checked) {
            $checked = [];
        } elseif (!is_array($checked)) {
            // a number set by code (a TINYINT read as an int) reads as its string
            $checked = explode(',', (string) $checked);
        }

        $this->checkedList = array_values($checked);

        if (count($this->checkedList) > 1 && false === $this->arrayName) {
            $this->checkedList = [$this->checkedList[0]];
        }

        foreach ($this->list as $item) {
            $item->withChecked($this->isChecked($item->getValue()));
        }
    }

    /**
     * Fails only when the row is required and nothing is checked; the error carries
     * FormError::REQUIRED and the label in bold.
     */
    public function validate(FormData $data): bool
    {
        $this->errors = [];

        if (true === $this->required && !$this->checkedList) {
            $label = $this->labelText ? '<strong>' . $this->labelText . '</strong>: ' : '';
            $this->errors[] = new FormValidationError(
                FormError::REQUIRED,
                $label . $this->getRequiredErrorMessage(),
            );
            return false;
        }

        return true;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `boxes`, `list` (each item's data, disabled ones last when asked), and
     * `vertical`, `nbCols` (more than 1) and `maxSelection` when set.
     */
    public function toData(): array
    {
        if ('' !== $this->prefix) {
            foreach ($this->list as $item) {
                $item->setPrefix($this->prefix);
            }
        }

        $data = parent::toData();

        if (true === $this->vertical) {
            $data['vertical'] = true;
        }

        if ($this->nbCols > 1) {
            $data['nbCols'] = $this->nbCols;
        }

        if ($this->maxSelection > 0) {
            $data['maxSelection'] = $this->maxSelection;
        }

        $data['boxes'] = $this->boxes;
        $data['list'] = $this->toDataList();

        return $data;
    }

    /**
     * The message of a required row with nothing checked.
     */
    protected function getRequiredErrorMessage(): string
    {
        return $this->requiredErrorMessage;
    }

    /**
     * Each item's renderer data; the disabled items last when asked.
     *
     * @return list<array<string, mixed>>
     */
    protected function toDataList(): array
    {
        $list = [];
        $disabled = [];
        foreach ($this->list as $item) {
            if (true === $this->disabledAtTheEnd && true === $item->disabled) {
                $disabled[] = $item->toData();
                continue;
            }

            $list[] = $item->toData();
        }

        if ($disabled) {
            $list = array_merge($list, $disabled);
        }

        return $list;
    }

    /**
     * The labels of the checked items, comma-separated.
     */
    protected function toStatic(): string
    {
        return $this->readableValue();
    }

    /**
     * The labels of the checked items, comma-separated; '' when none is checked.
     */
    protected function readableValue(): string
    {
        $readable = [];

        foreach ($this->list as $item) {
            if ($this->isChecked($item->getValue())) {
                $readable[] = $item->label;
            }
        }

        return $readable ? implode(', ', $readable) : '';
    }

    /**
     * Adds the `vertical` class, or `data-cols` and `data-max-selection` for a
     * horizontal list, and the boxes class ('checkbox' or 'radio') unless readonly.
     */
    protected function renderAttrs(): array
    {
        if (true === $this->vertical) {
            array_unshift($this->styles, 'vertical');
        } else {
            if ($this->nbCols > 1) {
                $this->dataAttrs['cols'] = $this->nbCols;
            }
            if ($this->maxSelection > 0) {
                $this->dataAttrs['max-selection'] = $this->maxSelection;
            }
        }

        if (false === $this->readonly) {
            $this->addStyle($this->boxes);
        }

        return parent::renderAttrs();
    }

    /**
     * Passes the row's array-name flag to each item, on or off.
     */
    protected function bubbleFieldConfig(): void
    {
        // both ways: withArrayName(false) may come after the items were added
        foreach ($this->list as $item) {
            $item->withArrayName($this->arrayName);
        }
    }

    /**
     * Exact match as strings, like SelectField: '1' is not '01'.
     */
    protected function isChecked(mixed $value): bool
    {
        return in_array((string) $value, array_map('strval', $this->checkedList), true);
    }
}
