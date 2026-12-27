<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;

/**
 * An <input type="search">, with autocomplete "search".
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Search extends InputField
{
    public protected(set) string $type = 'search';
    public protected(set) string $autocomplete = 'search';
}
