<?php

declare(strict_types=1);

namespace JDZ\Form\FormRow;

use JDZ\Form\Contract\BooleanInterface;
use JDZ\Form\Field\Radio;
use JDZ\Form\FormData;

/**
 * A yes / no row: two radios, "1" (Yes) and "0" (No), posted as one value.
 *
 * The radios are built from the yes / no texts when the row is filled or
 * rendered, if no list is set.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Boolean extends Checkboxes implements BooleanInterface
{
    protected string $yesText = 'Yes';
    protected string $noText = 'No';

    /**
     * Radios, no array name, and the `boolean` class.
     */
    public function __construct(string $name)
    {
        $this->setBoxes('radio');
        $this->withArrayName(false);
        $this->addStyle('boolean');

        parent::__construct($name);
    }

    /**
     * {@inheritDoc}
     */
    public function setYesText(string $yesText): static
    {
        $this->yesText = $yesText;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setNoText(string $noText): static
    {
        $this->noText = $noText;
        return $this;
    }

    /**
     * Builds the two radios from the yes / no texts; the given list is ignored.
     *
     * @param array $list ignored
     */
    public function setList(array $list = []): static
    {
        $list = [];

        $yes = new Radio($this->name);
        $yes->init();
        $yes->setCheckboxValue("1");
        $yes->setCheckboxLabel($this->yesText);

        $no = new Radio($this->name);
        $no->init();
        $no->setCheckboxValue("0");
        $no->setCheckboxLabel($this->noText);

        $list[] = $yes;
        $list[] = $no;

        return parent::setList($list);
    }

    /**
     * {@inheritDoc}
     *
     * Builds the radios first when the list is empty.
     */
    public function toData(): array
    {
        if ([] === $this->list) {
            $this->setList();
        }

        return parent::toData();
    }

    /**
     * Builds the radios when the list is empty, then checks the one whose value is the
     * data's, compared as a string: "1" checks Yes, "0" No, nothing neither.
     */
    public function onFillValues(FormData $data): void
    {
        if ([] === $this->list) {
            $this->setList();
        }

        // one answer: a list posted for it is no answer
        if (is_array($data->get($this->name))) {
            $data->set($this->name, '');
        }

        parent::onFillValues($data);

        foreach ($this->list as $item) {
            $item->withChecked((string) $data->get($this->name) === $item->value);
        }
    }
}
