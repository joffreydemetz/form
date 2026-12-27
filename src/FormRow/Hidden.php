<?php

declare(strict_types=1);

namespace JDZ\Form\FormRow;

use JDZ\Form\FormRow;

/**
 * A row for a hidden field: rendered by the `form.hidden` template, without a label.
 * Added to a form without a fieldset name, it stays outside the fieldsets.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Hidden extends FormRow
{
    protected string $renderer = 'form.hidden';
    protected bool $label = false;
}
