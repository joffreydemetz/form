<?php

declare(strict_types=1);

namespace JDZ\Form\Contract;

/**
 * A field whose text has a maximum length: an InputField or a TextareaField.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface MaxlengthInterface
{
    /**
     * The maximum number of characters; 0 is no limit.
     */
    public function getMaxlength(): int;
}
