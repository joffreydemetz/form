<?php

declare(strict_types=1);

namespace JDZ\Form\Rule;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule;

/**
 * An absolute http(s) URL with a host, or a link inside the site ("/contact",
 * "?page=2", "#tarifs") — what UrlFilter hands over.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class UrlRule extends Rule
{
    public protected(set) string $name = 'url';
    public protected(set) string $message = 'Invalid url';
    public protected(set) ?FormError $errorCode = FormError::INVALID_URL;

    /**
     * Passes when the field is empty.
     *
     * @throws InvalidException when the value is not a URL (see isUrl())
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        if (true === $field->isEmpty()) {
            return;
        }

        foreach ($this->texts($field, $data) as $text) {
            if (null === $text || false === self::isUrl($text)) {
                throw new InvalidException($this->message, $this->errorCode);
            }
        }
    }

    /**
     * Whether the value is a link inside the site (no space) or an absolute URL
     * with the http or https scheme and a host.
     */
    public static function isUrl(string $value): bool
    {
        if (1 === \preg_match('~^(/(?!/)|\?|#)\S*$~', $value)) {
            return true;
        }

        if (false === \filter_var($value, \FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = \parse_url($value);

        return \in_array(\strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) && '' !== ($parts['host'] ?? '');
    }
}
