<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;

/**
 * An <input type="url">: an absolute http(s) URL or a link inside the site.
 * Cleaned by UrlFilter, checked by UrlRule.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Url extends InputField
{
    public protected(set) string $type = 'url';
    public protected(set) string $placeholder = 'https://';
    public protected(set) string $autocomplete = 'url';
    public protected(set) string $errorMessage = 'Invalid url';

    /**
     * {@inheritDoc}
     *
     * Adds a UrlFilter.
     */
    public function init(): void
    {
        parent::init();

        $this->addFilter(
            new \JDZ\Form\Filter\UrlFilter(),
        );
    }

    /**
     * {@inheritDoc}
     *
     * Adds a UrlRule first, with the field's error message, unless a 'url' rule is set.
     */
    public function validate(\JDZ\Form\FormData $data): bool
    {
        if (!isset($this->rules['url'])) {
            $this->addRule(new \JDZ\Form\Rule\UrlRule($this->errorMessage));
        }

        return parent::validate($data);
    }
}
