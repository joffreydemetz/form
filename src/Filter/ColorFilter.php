<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Filter;

/**
 * A hex colour ('color'): "#RRGGBB", upper case.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ColorFilter extends Filter
{
    public string $name = 'color';

    /**
     * Tags and the leading "#" are stripped and the digits upper-cased; a 3-digit
     * shorthand is expanded (ABC -> #AABBCC), anything that is not 3 or 6 hex digits
     * gives "#000000". No value gives ''.
     *
     * @param mixed $value
     */
    public function clean($value): mixed
    {
        $value = parent::clean($value);

        // no colour given is no colour (it used to become #000000)
        if (null === $value || '' === $value) {
            return '';
        }

        if ('' !== $value) {
            $value = strip_tags($value);
            $value = strtoupper($value);
            $value = trim($value, "# \t\n\r\0\x0B");
        }

        if (
            '' === $value // A color field can't be empty, we default to black. This is the same as the HTML5 spec.
            || !ctype_xdigit($value) // not hexa
            || (6 <> strlen($value) && 3 <> strlen($value)) // The value must be 6 or 3 characters long
        ) {
            $value = '000000';
        }

        // a color input's value is always #rrggbb: expand the shorthand (ABC -> AABBCC)
        if (3 === strlen($value)) {
            $value = $value[0] . $value[0] . $value[1] . $value[1] . $value[2] . $value[2];
        }

        return '#' . $value;
    }
}
