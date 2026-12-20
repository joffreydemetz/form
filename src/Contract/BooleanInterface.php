<?php

declare(strict_types=1);

namespace JDZ\Form\Contract;

/**
 * A yes / no row: two radios posting "1" and "0".
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface BooleanInterface extends CheckboxesInterface
{
    /**
     * The label of the "1" radio; 'Yes' by default. Set it before the list is built.
     */
    public function setYesText(string $yesText): static;

    /**
     * The label of the "0" radio; 'No' by default. Set it before the list is built.
     */
    public function setNoText(string $noText): static;
}
