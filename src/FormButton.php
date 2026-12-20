<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Renderer\Button;

/**
 * A form button: a Button with the `btn` class. Its tag is 'a', like any Button:
 * setTag('button') makes it a <button>.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class FormButton extends Button
{
    /**
     * @param string $name the key it is stored under in the form
     */
    public function __construct(string $name)
    {
        parent::__construct($name);

        $this->addStyle('btn');
    }
}
