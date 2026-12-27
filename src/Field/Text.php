<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;

/**
 * An <input type="text">, 250 characters at most by default.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Text extends InputField
{
    public protected(set) int $maxlength = 250;
}
