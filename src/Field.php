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

    public function __construct(string $name, array $config = [])
    {
        $this->setName($name);
    }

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

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function setValue($value): static
    {
        if (false === $this->immutable) {
            $this->value = $value;
        }
        return $this;
    }

    public function setDefault($default): static
    {
        $this->default = $default;
        return $this;
    }

    public function setErrorMessage(string $errorMessage): static
    {
        $this->errorMessage = $errorMessage;
        return $this;
    }

    public function setPrefix(string $prefix): static
    {
        $this->prefix = $prefix;
        return $this;
    }

    public function setAutocomplete(string $autocomplete): static
    {
        $this->autocomplete = $autocomplete;
        return $this;
    }

    public function setFilters(array $filters): static
    {
        foreach ($filters as $filter) {
            $this->addFilter($filter);
        }

        return $this;
    }

    public function addFilter(Filter $filter): static
    {
        if (!isset($this->filters[$filter->name])) {
            $this->filters[$filter->name] = $filter;
        }
        return $this;
    }

    public function getFilter(string $name): ?Filter
    {
        if (isset($this->filters[$name])) {
            return $this->filters[$name];
        }
        return null;
    }

    public function removeFilter(string $name): static
    {
        if (isset($this->filters[$name])) {
            unset($this->filters[$name]);
        }
        return $this;
    }

    public function setRules(array $rules): static
    {
        // keyed by name, like addRule(): a second rule of the same name replaces the first
        $this->rules = [];
        foreach ($rules as $rule) {
            $this->rules[$rule->name] = $rule;
        }
        return $this;
    }

    public function addRule(Rule $rule, bool $replace = false): static
    {
        if (false === $replace && isset($this->rules[$rule->name])) {
            throw new \RuntimeException('Rule already set for ' . $rule->name);
        }

        $this->rules[$rule->name] = $rule;
        return $this;
    }

    public function removeRule(string $name): static
    {
        if (isset($this->rules[$name])) {
            unset($this->rules[$name]);
        }
        return $this;
    }

    public function noRules(): static
    {
        $this->rules = [];
        return $this;
    }

    public function withRequired(bool $required = true): static
    {
        $this->required = $required;
        return $this;
    }

    public function withDisabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;
        return $this;
    }

    public function withReadonly(bool $readonly = true): static
    {
        $this->readonly = $readonly;
        return $this;
    }

    public function withImmutable(bool $immutable = true): static
    {
        $this->immutable = $immutable;
        return $this;
    }

    public function withArrayName(bool $arrayName = true): static
    {
        $this->arrayName = $arrayName;
        return $this;
    }

    public function withNoCheck(bool $noCheck = true): static
    {
        $this->noCheck = $noCheck;
        return $this;
    }

    public function isStaticEmpty(): bool
    {
        return '' === $this->toStatic();
    }

    public function isEmpty(): bool
    {
        return '' === $this->value || null === $this->value;
    }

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
                    $e->getMessage()
                );
            }
        }

        return empty($this->errors);
    }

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

    public function toStatic(): string
    {
        // A disabled field renders its value as static text, and an unset value
        // is a legitimate state (a locked row with nothing filled in yet) — so
        // cast rather than let the declared string return type fatal.
        return (string)($this->getValue() ?? '');
    }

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

    public function setPosition(int|string $position): static
    {
        $this->position = (int)$position;
        return $this;
    }
}
