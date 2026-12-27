<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;
use JDZ\Form\FormData;

/**
 * An <input type="password"> with an optional policy (setPw()): the counts of
 * upper case, lower case, digit and special characters, and a length range.
 *
 * Without a policy, the value is not checked (a login form). The value is never
 * cut to the maxlength: an over-long one fails the policy instead.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Password extends InputField
{
    public protected(set) string $type = 'password';
    public protected(set) string $autocomplete = 'new-password';
    public protected(set) string $errorMessage = 'Invalid password';

    // an over-long password is rejected by the policy ({min,max}), never shortened
    protected bool $truncatesToMaxlength = false;

    /** @var array<string, int> */
    public protected(set) array $pw = [
        'min' => 8,
        'max' => 20,
        'upper' => 1,
        'lower' => 1,
        'digit' => 1,
        'special' => 1,
    ];

    /**
     * Sets the policy, merged over the defaults (min 8, max 20, upper, lower, digit and
     * special 1 each; 0 drops a class). Also renders it as data-* attributes, sets the
     * maxlength to `max` and the pattern to the policy's regex.
     *
     * @param array{min?: int, max?: int, upper?: int, lower?: int, digit?: int, special?: int} $config
     */
    public function setPw(array $config): static
    {
        $this->pw = array_merge($this->pw, $config);

        foreach ($this->pw as $k => $v) {
            $this->dataAttrs[$k] = $v;
        }

        $this->maxlength = $this->pw['max'];
        $this->pattern = $this->buildPattern();

        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * With a policy, adds a PasswordRule on its pattern first, unless a 'password'
     * rule is set or withNoCheck() was called.
     */
    public function validate(FormData $data): bool
    {
        // no policy (setPw() never called, e.g. a login form): nothing to check against
        if (false === $this->noCheck && '' !== $this->pattern && !isset($this->rules['password'])) {
            $rule = new \JDZ\Form\Rule\PasswordRule($this->errorMessage);
            $rule->setPattern($this->pattern);
            $this->addRule($rule);
        }

        return parent::validate($data);
    }

    /**
     * The policy as a regex: a lookahead per character class, no white space, and the
     * length range.
     */
    protected function buildPattern(): string
    {
        $pattern = '^';

        if ($this->pw['upper'] === 1) {
            $pattern .= '(?=.*[A-Z])';
        } elseif ($this->pw['upper'] > 1) {
            $pattern .= '(?=(.*[A-Z]){' . $this->pw['upper'] . ',})';
        }

        if ($this->pw['lower'] === 1) {
            $pattern .= '(?=.*[a-z])';
        } elseif ($this->pw['lower'] > 1) {
            $pattern .= '(?=(.*[a-z]){' . $this->pw['lower'] . ',})';
        }

        if ($this->pw['digit'] === 1) {
            $pattern .= '(?=.*[\d])';
        } elseif ($this->pw['digit'] > 1) {
            $pattern .= '(?=(.*[\d]){' . $this->pw['digit'] . ',})';
        }

        if ($this->pw['special'] === 1) {
            $pattern .= '(?=.*[\W])';
        } elseif ($this->pw['special'] > 1) {
            $pattern .= '(?=(.*[\W]){' . $this->pw['special'] . ',})';
        }

        $pattern .= '(?!.*\s).{' . $this->pw['min'] . ',' . $this->pw['max'] . '}$';

        return $pattern;
    }
}
