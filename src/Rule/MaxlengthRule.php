<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * Cuts a value to the field's maxlength ('maxlength'), in characters. It never
 * fails: the value is shortened in the field and the data instead.
 *
 * The field needs a public `maxlength` (an InputField or a TextareaField); 0 is no limit.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MaxlengthRule extends Rule
{
    public string $name = 'maxlength';
    public string $message = 'Too many characters';
    public ?FormError $errorCode = FormError::TOO_MANY_CHARS;

    /**
     * Cuts the value, or each string of a list, to maxlength characters; non-string
     * values are kept.
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if (false === $field->isEmpty()) {
            $value = $data->get($field->getName());

            if ($field->maxlength > 0) {
                // an arrayName input: the length applies to each value, like the HTML maxlength
                $maxlength = $field->maxlength;
                $cut = \is_array($value)
                    ? array_map(fn (mixed $item): mixed => $this->cut($item, $maxlength), $value)
                    : $this->cut($value, $maxlength);

                if ($cut !== $value) {
                    $field->setValue($cut);
                    $data->set($field->getName(), $cut);
                }
            }
        }
    }

    /**
     * A string longer than the limit, cut after that many characters; any other value as it is.
     */
    private function cut(mixed $value, int $maxlength): mixed
    {
        if (\is_string($value) && mb_strlen($value) > $maxlength) {
            return mb_substr($value, 0, $maxlength);
        }

        return $value;
    }
}
