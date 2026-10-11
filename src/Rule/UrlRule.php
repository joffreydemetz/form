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
    public string $name = 'url';
    public string $message = 'Invalid url';
    public ?FormError $errorCode = FormError::INVALID_URL;

    public function execute(FieldInterface $field, FormData $data): void
    {
        if (true === $field->isEmpty()) {
            return;
        }

        $value = $data->get($field->getName());

        if (!\is_string($value) || false === self::isUrl($value)) {
            throw new InvalidException($this->message, $this->errorCode);
        }
    }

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
