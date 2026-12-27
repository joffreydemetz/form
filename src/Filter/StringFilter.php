<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Filter;

/**
 * Plain text ('string'): the filter every field has.
 *
 * Config: `authTags`, the tag names kept (['b', 'i']; none by default), and
 * `emptyString`, the value returned for nothing ('' by default).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class StringFilter extends Filter
{
    public string $name = 'string';

    /**
     * @param array{authTags?: list<string>, emptyString?: mixed} $config
     */
    public function __construct(array $config = [])
    {
        $config = array_merge([
            // 'authTags' => [],
            // 'emptyString' => '',
        ], $config);

        parent::__construct($config);
    }

    /**
     * The value as a trimmed string, parsed as HTML: <script> blocks are dropped and
     * the other tags stripped (but `authTags`). The text comes back HTML-encoded:
     * "&" and "<" as &amp; and &lt;. null and numbers are cast; nothing gives
     * `emptyString`, "0" is kept.
     *
     * @param mixed $value
     */
    protected function clean($value): mixed
    {
        // a missing value (null) or a number is cleaned as a string
        $value = (string) parent::clean($value ?? '');

        $value = \mb_encode_numericentity(
            \htmlspecialchars_decode(\htmlentities($value, \ENT_NOQUOTES, 'UTF-8', false), \ENT_NOQUOTES),
            [0x80, 0x10FFFF, 0, ~0],
            'UTF-8',
        );

        // empty() would also swallow the value "0"
        if ('' === $value) {
            return $this->config->get('emptyString', '');
        }

        try {
            $doc = new \DOMDocument('1.0', 'UTF-8');
            $doc->preserveWhiteSpace = false;

            // a bare "&" or "<" in plain text is not worth a PHP warning per save
            $useInternal = \libxml_use_internal_errors(true);
            $doc->loadHtml($value);
            \libxml_clear_errors();
            \libxml_use_internal_errors($useInternal);

            // getElementsByTagName() is a LIVE list: walk it backwards, so a
            // removal never shifts the items still to visit
            $els = $doc->getElementsByTagName('script');
            for ($i = $els->length - 1; $i >= 0; $i--) {
                $els->item($i)->parentNode->removeChild($els->item($i));
            }

            $body = $doc->getElementsByTagName('body');

            if ($body && 0 < $body->length) {
                $body = $body->item(0);
                $value = $doc->savehtml($body);
                $value = substr($value, 6, -7);
            } else {
                return $this->config->get('emptyString', '');
            }
        } catch (\Exception $e) {
            return $this->config->get('emptyString', '');
        }

        if ('' !== $value) {
            if ($authTags = $this->config->getArray('authTags')) {
                $value = strip_tags($value, '<' . implode('><', $authTags) . '>');
            } else {
                $value = strip_tags($value);
            }
        }

        return $value;
    }
}
