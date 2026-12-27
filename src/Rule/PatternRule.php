<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * The value must match a regular expression ('pattern').
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class PatternRule extends Rule
{
    public protected(set) string $name = 'pattern';
    public protected(set) string $pattern = '';
    public protected(set) ?FormError $errorCode = FormError::PATTERN_MISMATCH;

    /**
     * The regular expression, without delimiters or flags: it is wrapped in "/…/", so a
     * "/" must be escaped. Anchor it with ^ and $ to match the whole value.
     */
    public function setPattern(string $pattern): static
    {
        $this->pattern = $pattern;
        return $this;
    }

    /**
     * Passes when the field is empty.
     *
     * @throws \LogicException   when no pattern is set
     * @throws InvalidException  when the value does not match
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if ('' === $this->pattern) {
            throw new \LogicException(static::class . ' has no pattern: call setPattern()');
        }

        if (false === $field->isEmpty()) {
            foreach ($this->texts($field, $data) as $text) {
                if (null === $text || !preg_match("/" . $this->pattern . "/", $text)) {
                    throw new InvalidException($this->message, $this->errorCode);
                }
            }
        }
    }
}
