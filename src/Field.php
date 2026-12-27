<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Filter\StringFilter;
use JDZ\Form\Rule\RequiredRule;
use JDZ\Form\Exception\RuleException;
use JDZ\Form\FormValidationError;
use JDZ\Renderer\Element;

/**
 * The base of every field: a value, its filters and rules, and the flags that
 * shape how it is posted and rendered.
 *
 * Filters clean the value in the FormData (a StringFilter, plus the type's own
 * filter, added by init()); rules check it and collect their errors.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class Field extends Element implements FieldInterface
{
    public string $uid = '';
    private static int $uidSequence = 0;
    public string $prefix = '';
    public string $autocomplete = '';
    public string $errorMessage = 'Incorrect value';
    public bool $required = false;
    public bool $disabled = false;
    public bool $readonly = false;
    public bool $arrayName = false;
    public bool $noCheck = false;
    public bool $immutable = false;
    public array $filters = [];
    public array $rules = [];
    public mixed $value = null;
    public string $default = '';
    public array $errors = [];
    protected string $renderer = 'field';

    /**
     * @param array<string, mixed> $config unused here; a Date reads its timezone from `tz`
     */
    public function __construct(string $name, array $config = [])
    {
        $this->setName($name);
    }

    /**
     * Adds the field's filters: a StringFilter, and the type's own in a subclass.
     * filter() calls it when no filter has been set.
     */
    public function init(): void
    {
        $this->addFilter(new StringFilter());
    }

    /**
     * A clone is an independent copy of the field: same settings and value,
     * its own filters and rules (D22-7; the subclasses used to reset state).
     */
    public function __clone()
    {
        parent::__clone();

        foreach ($this->filters as $name => $filter) {
            $this->filters[$name] = clone $filter;
        }

        foreach ($this->rules as $name => $rule) {
            $this->rules[$name] = clone $rule;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getValue(): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    public function setValue($value): static
    {
        if (false === $this->immutable) {
            $this->value = $value;
        }
        return $this;
    }

    /**
     * The value onFillValues() uses when the data has none.
     *
     * @param string $default
     */
    public function setDefault($default): static
    {
        $this->default = $default;
        return $this;
    }

    /**
     * The message of the rule a field type adds when it validates (email, url, tel,
     * date, time, color, password).
     */
    public function setErrorMessage(string $errorMessage): static
    {
        $this->errorMessage = $errorMessage;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setPrefix(string $prefix): static
    {
        $this->prefix = $prefix;
        return $this;
    }

    /**
     * The `autocomplete` attribute; '' renders none.
     */
    public function setAutocomplete(string $autocomplete): static
    {
        $this->autocomplete = $autocomplete;
        return $this;
    }

    /**
     * Adds each filter (see addFilter()); the filters already set are kept.
     *
     * @param list<Filter> $filters
     */
    public function setFilters(array $filters): static
    {
        foreach ($filters as $filter) {
            $this->addFilter($filter);
        }

        return $this;
    }

    /**
     * Adds a filter, keyed by its name; a filter of a name already set is ignored.
     * Filters run in the order they were added.
     */
    public function addFilter(Filter $filter): static
    {
        if (!isset($this->filters[$filter->name])) {
            $this->filters[$filter->name] = $filter;
        }
        return $this;
    }

    /**
     * The filter of that name ('string', 'int', 'date'…), or null.
     */
    public function getFilter(string $name): ?Filter
    {
        if (isset($this->filters[$name])) {
            return $this->filters[$name];
        }
        return null;
    }

    /**
     * Removes the filter of that name; an unknown name is ignored.
     */
    public function removeFilter(string $name): static
    {
        if (isset($this->filters[$name])) {
            unset($this->filters[$name]);
        }
        return $this;
    }

    /**
     * Replaces the rules, keyed by name: of two rules of the same name, the last one is kept.
     *
     * @param list<Rule> $rules
     */
    public function setRules(array $rules): static
    {
        // keyed by name, like addRule(): a second rule of the same name replaces the first
        $this->rules = [];
        foreach ($rules as $rule) {
            $this->rules[$rule->name] = $rule;
        }
        return $this;
    }

    /**
     * Adds a rule, keyed by its name. Rules run in the order they were added.
     *
     * @param bool $replace replace a rule of the same name instead of throwing
     *
     * @throws \RuntimeException when a rule of that name is set and $replace is false
     */
    public function addRule(Rule $rule, bool $replace = false): static
    {
        if (false === $replace && isset($this->rules[$rule->name])) {
            throw new \RuntimeException('Rule already set for ' . $rule->name);
        }

        $this->rules[$rule->name] = $rule;
        return $this;
    }

    /**
     * Removes the rule of that name; an unknown name is ignored.
     */
    public function removeRule(string $name): static
    {
        if (isset($this->rules[$name])) {
            unset($this->rules[$name]);
        }
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function noRules(): static
    {
        $this->rules = [];
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withRequired(bool $required = true): static
    {
        $this->required = $required;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withDisabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withReadonly(bool $readonly = true): static
    {
        $this->readonly = $readonly;
        return $this;
    }

    /**
     * An immutable field ignores setValue(): it keeps the value it has, whatever is
     * filled or filtered (the data still holds the filled or cleaned value).
     */
    public function withImmutable(bool $immutable = true): static
    {
        $this->immutable = $immutable;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withArrayName(bool $arrayName = true): static
    {
        $this->arrayName = $arrayName;
        return $this;
    }

    /**
     * Skips the check a field type adds when it validates: the address of an Email,
     * the policy of a Password.
     */
    public function withNoCheck(bool $noCheck = true): static
    {
        $this->noCheck = $noCheck;
        return $this;
    }

    /**
     * Whether toStatic() gives ''.
     */
    public function isStaticEmpty(): bool
    {
        return '' === $this->toStatic();
    }

    /**
     * {@inheritDoc}
     */
    public function isEmpty(): bool
    {
        return '' === $this->value || null === $this->value;
    }

    /**
     * {@inheritDoc}
     *
     * A field with no filter set gets its own first (see init()).
     */
    public function filter(FormData $data): static
    {
        // no filter set by hand: the field's own (init() adds the StringFilter
        // and the type's filter — the sites never call init() themselves)
        if (empty($this->filters)) {
            $this->init();
        }

        if (true === $this->disabled) {
            $data->erase($this->name);
        } else {
            foreach ($this->filters as $filter) {
                $filter->execute($this, $data);
            }
        }

        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * A required field without a 'required' rule gets a RequiredRule first. Each failed
     * rule adds a FormValidationError to `errors`, with the rule's code (or the
     * exception's, or FormError::CUSTOM).
     */
    public function validate(FormData $data): bool
    {
        // each validation starts clean: a value fixed since the last one must pass
        $this->errors = [];

        if (true === $this->disabled) {
            $data->erase($this->name);
            return true;
        }

        $rules = $this->rules;

        if (true === $this->required && !isset($rules['required'])) {
            array_unshift($rules, new RequiredRule('This field is required'));
        }

        foreach ($rules as $rule) {
            try {
                $rule->execute($this, $data);
            } catch (RuleException $e) {
                $this->errors[] = new FormValidationError(
                    $e->errorCode ?? $rule->errorCode ?? FormError::CUSTOM,
                    $e->getMessage(),
                );
            }
        }

        return empty($this->errors);
    }

    /**
     * {@inheritDoc}
     */
    public function onFillValues(FormData $data): void
    {
        if (false === $data->has($this->name)) {
            $value = $this->default;
        } else {
            $value = $data->get($this->name);
        }

        $data->set($this->name, $value);
        $this->setValue($value);
    }

    /**
     * The field as the renderer consumes it. Every value in here is RAW —
     * value, content, placeholder, pattern, attributes: the renderer escapes
     * each once (D18, 1.2.0; InputField used to escape the value itself).
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['name'] = $this->name;

        if (true === $this->disabled) {
            $data['static'] = true;
            $data['staticValue'] = $this->toStatic();
        }

        if ($this->value) {
            $data['value'] = $this->value;
        }

        return $data;
    }

    /**
     * The value cast to a string; '' when none is set.
     */
    public function toStatic(): string
    {
        // A disabled field renders its value as static text, and an unset value
        // is a legitimate state (a locked row with nothing filled in yet) — so
        // cast rather than let the declared string return type fatal.
        return (string) ($this->getValue() ?? '');
    }

    /**
     * Adds `id` (the uid, or a generated "jf-<hash>-<n>" kept for later renders),
     * `name` (with the prefix and "[]"), and `autocomplete`, `required`, `disabled`
     * and `readonly` when set.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        // Every rendered field gets an id so labels can carry for= (a11y).
        // Lazy: an explicitly assigned uid wins; the sequence suffix keeps
        // same-named fields across forms on one page collision-free.
        if ('' === $this->uid) {
            $this->uid = 'jf-' . substr(md5($this->prefix . '|' . $this->name), 0, 8) . '-' . ++self::$uidSequence;
        }
        $attrs['id'] = $this->uid;

        if ($this->prefix) {
            $attrs['name'] = $this->prefix . '[' . $this->name . ']';
        } else {
            $attrs['name'] = $this->name;
        }

        if (true === $this->arrayName) {
            $attrs['name'] .= '[]';
        }

        if ('' !== $this->autocomplete) {
            $attrs['autocomplete'] = $this->autocomplete;
        }

        if (true === $this->required) {
            $attrs['required'] = 'true';
        }

        if (true === $this->disabled) {
            $attrs['disabled'] = 'true';
        }

        if (true === $this->readonly) {
            $attrs['readonly'] = 'true';
        }

        return $attrs;
    }

    /**
     * @param int|string $position cast to int
     */
    public function setPosition(int|string $position): static
    {
        $this->position = (int) $position;
        return $this;
    }
}
