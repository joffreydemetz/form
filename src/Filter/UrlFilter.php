<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Filter;

/**
 * A URL ('url'): an absolute http(s) URL, or a link inside the site kept as it is.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class UrlFilter extends Filter
{
    public string $name = 'url';

    /**
     * A link inside the site ("/contact", "?page=2", "#tarifs") is kept; any other
     * value is rebuilt from its parts with the http scheme when it has none or
     * another one than http(s) ("example.com/x" -> "http://example.com/x"). A value
     * parse_url() cannot read ("http:///x") is kept as typed, for UrlRule to reject.
     *
     * @param mixed $value
     */
    public function clean($value): mixed
    {
        $value = parent::clean($value);

        // a link inside the site ("/contact", "?page=2", "#tarifs") needs no scheme
        if (\is_string($value) && 1 === \preg_match('~^(/(?!/)|\?|#)~', $value)) {
            return $value;
        }

        if ('' !== $value) {
            $urlParts = \parse_url($value);

            if (false === $urlParts) {
                return $value;
            }

            if (\array_key_exists('scheme', $urlParts)) {
                if (!\in_array($urlParts['scheme'], ['http', 'https'])) {
                    $urlParts['scheme'] = 'http';
                }
            } else {
                $urlParts['scheme'] = 'http';
            }

            $scheme = isset($urlParts['scheme']) ? $urlParts['scheme'] . '://' : '';
            $host = isset($urlParts['host']) ? $urlParts['host'] : '';
            $port = isset($urlParts['port']) ? ':' . $urlParts['port'] : '';
            $path = isset($urlParts['path']) ? $urlParts['path'] : '';
            $query = isset($urlParts['query']) ? '?' . $urlParts['query'] : '';
            $fragment = isset($urlParts['fragment']) ? '#' . $urlParts['fragment'] : '';
            $user = isset($urlParts['user']) ? $urlParts['user'] : '';
            $pass = isset($urlParts['pass']) ? ':' . $urlParts['pass'] : '';

            $credentials = ($user || $pass) ? "$pass@" : '';

            $value = $scheme . $user . $credentials . $host . $port . $path . $query . $fragment;
        }

        return $value;
    }
}
