<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\Field\Checkbox;

/**
 * One radio button (an item of a Checkboxes or Boolean row): a Checkbox of type radio.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Radio extends Checkbox
{
    protected string $renderer = 'radio';
    public protected(set) string $type = 'radio';
}
