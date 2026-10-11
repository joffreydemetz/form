<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Contract\FormInterface;
use JDZ\Form\Contract\FormFieldsetInterface;
use JDZ\Form\Contract\FormRowInterface;
use JDZ\Form\Exception\FormException;
use JDZ\Form\FormData;
use JDZ\Form\FormRow;
use JDZ\Form\FormFieldset;
use JDZ\Form\FormButton;
use JDZ\Renderer\Element;

class Form extends Element implements FormInterface
{
    protected string $renderer = 'form';
    protected string $prefix = '';
    protected string $action = '';
    protected string $method = FormInterface::METHOD_POST;
    protected bool $multipart = false;
    protected bool $vertical = true;
    protected bool $wide = false;
    protected array $errors = [];
    protected array $fieldsets = [];
    protected array $formRows = [];
    protected array $buttons = [];
    protected FormData $data;

    protected bool $csrf = false;
    protected bool $captcha = false;

    public function __construct(string $name)
    {
        $this->setName($name);
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function isMultipart(): bool
    {
        return $this->multipart;
    }

    public function isVertical(): bool
    {
        return $this->vertical;
    }

    public function isWide(): bool
    {
        return $this->wide;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getFieldsets(): array
    {
        return $this->fieldsets;
    }

    public function getFormRows(): array
    {
        return $this->formRows;
    }

    public function getButtons(): array
    {
        return $this->buttons;
    }

    public function getData(): FormData
    {
        return $this->data;
    }

    public function usesCsrf(): bool
    {
        return $this->csrf;
    }

    public function usesCaptcha(): bool
    {
        return $this->captcha;
    }

    public function withCaptcha(bool $captcha = true): static
    {
        $this->captcha = $captcha;
        return $this;
    }

    protected function onBeforeInit(FormData $data): void {}

    public function init(FormData $data): void
    {
        $this->onBeforeInit($data);

        $this->setData($data);

        $this->populate();
        $this->onAfterPopulate();
        $this->onFillValues();
        $this->onPrepare();

        $fieldsets = array_keys($this->fieldsets);
        if (false !== ($k = array_search('main', $fieldsets))) {
            unset($fieldsets[$k]);
        }
        if (false !== ($k = array_search('captcha', $fieldsets))) {
            unset($fieldsets[$k]);
        }
        $this->setFieldsetsOrder($fieldsets);
    }

    public function submit(): bool
    {
        $this->filter();
        $this->validate();
        return count($this->errors) === 0;
    }

    public function filter(): void
    {
        foreach ($this->fieldsets as $fieldset) {
            foreach ($fieldset->getFormRows() as $field) {
                $field->filter($this->data);
            }
        }

        foreach ($this->formRows as $field) {
            $field->filter($this->data);
        }
    }

    public function validate(): void
    {
        // each submit reports only its own errors
        $this->errors = [];

        foreach ($this->fieldsets as $fieldset) {
            foreach ($fieldset->getFormRows() as $field) {
                if (false === $field->validate($this->data)) {
                    $this->errors = array_merge($this->errors, $field->getErrors());
                }
            }
        }

        foreach ($this->formRows as $field) {
            if (false === $field->validate($this->data)) {
                $this->errors = array_merge($this->errors, $field->getErrors());
            }
        }
    }

    public function setData(FormData $data): static
    {
        $this->data = $data;
        return $this;
    }

    public function setPrefix(string $prefix): static
    {
        $this->prefix = $prefix;
        return $this;
    }

    public function setAction(string $action): static
    {
        $this->action = $action;
        return $this;
    }

    public function setMethod(string $method = FormInterface::METHOD_POST): static
    {
        $this->method = $method;
        return $this;
    }

    public function withCsrf(bool $csrf = true): static
    {
        $this->csrf = $csrf;
        return $this;
    }

    public function withMultipart(bool $multipart = true): static
    {
        $this->multipart = $multipart;
        return $this;
    }

    public function withVertical(bool $vertical = true): static
    {
        $this->vertical = $vertical;
        return $this;
    }

    public function withWide(bool $wide = true): static
    {
        $this->wide = $wide;
        return $this;
    }

    public function makeFormFieldset(string $name): FormFieldsetInterface
    {
        if ( $this->hasFieldset($name) ) {
            return $this->getFieldset($name);
        }

        return $this->addFieldset(new FormFieldset($name));
    }

    public function getFieldset(string $name): FormFieldsetInterface
    {
        if (!isset($this->fieldsets[$name])) {
            throw new FormException('Fieldset ' . $this->getName() . '.' . $name . ' not found');
        }

        return $this->fieldsets[$name];
    }

    public function addFieldset(FormFieldsetInterface $fieldset): FormFieldsetInterface
    {
        $name = $fieldset->getName();
        if (!isset($this->fieldsets[$name])) {
            $this->fieldsets[$name] = $fieldset;
        }

        return $this->getFieldset($name);
    }

    public function hasFieldset(string $name): bool
    {
        return isset($this->fieldsets[$name]);
    }

    public function removeFieldset(string $name): static
    {
        if (isset($this->fieldsets[$name])) {
            unset($this->fieldsets[$name]);
        }

        return $this;
    }

    public function makeFormRow(string $name, string $fieldsetName = ''): FormRowInterface
    {
        try {
            return $this->getFormRow($name);
        } catch (\Exception $e) {
        }

        return $this->addFormRow(new FormRow($name), $fieldsetName);
    }

    public function getFormRow(string $name, string $fieldsetName = ''): FormRowInterface
    {
        if ('' !== $fieldsetName) {
            $fieldset = $this->getFieldset($fieldsetName);
            if ($fieldset->hasFormRow($name)) {
                return $fieldset->getFormRow($name);
            }
        } else {
            foreach ($this->fieldsets as $fieldset) {
                if ($fieldset->hasFormRow($name)) {
                    return $fieldset->getFormRow($name);
                }
            }
        }

        if (!isset($this->formRows[$name])) {
            throw new FormException('Field ' . $this->getName() . '.' . $name . ' not found');
        }

        return $this->formRows[$name];
    }

    public function addFormRow(FormRowInterface $field, string $fieldsetName = ''): FormRowInterface
    {
        if ('' === $fieldsetName && 'form.hidden' !== $field->getRenderer()) {
            $fieldsetName = 'main';
        }

        if ('' !== $fieldsetName) {
            $fieldset = $this->getFieldset($fieldsetName);
            return $fieldset->addFormRow($field);
        }

        $name = $field->getName();
        if (!isset($this->formRows[$name])) {
            $this->formRows[$name] = $field;
        }

        // the stored row, as the fieldset path returns it
        return $this->formRows[$name];
    }

    public function hasFormRow(string $name, string $fieldsetName = ''): bool
    {
        if ('' !== $fieldsetName) {
            if ($this->hasFieldset($fieldsetName)) {
                $fieldset = $this->getFieldset($fieldsetName);
                return $fieldset->hasFormRow($name);
            }

            return false;
        }

        foreach ($this->fieldsets as $fieldset) {
            if (true === $fieldset->hasFormRow($name)) {
                return true;
            }
        }

        return isset($this->formRows[$name]);
    }

    public function removeFormRow(string $name, string $fieldsetName = ''): static
    {
        if ('' !== $fieldsetName) {
            $fieldset = $this->getFieldset($fieldsetName);
            $fieldset->removeFormRow($name);
            return $this;
        }

        foreach ($this->fieldsets as $fieldset) {
            if ($fieldset->hasFormRow($name)) {
                $fieldset->removeFormRow($name);
                return $this;
            }
        }

        if (isset($this->formRows[$name])) {
            unset($this->formRows[$name]);
        }

        return $this;
    }

    public function getButton(string $name): FormButton
    {
        if (!isset($this->buttons[$name])) {
            throw new FormException('Button ' . $this->getName() . '.' . $name . ' not found');
        }

        return $this->buttons[$name];
    }

    public function addButton(FormButton $button): FormButton
    {
        $name = $button->getName();
        if (!isset($this->buttons[$name])) {
            $this->buttons[$name] = $button;
        }

        return $this->getButton($name);
    }

    public function hasButton(string $name): bool
    {
        return isset($this->buttons[$name]);
    }

    public function removeButton(string $name): static
    {
        if (isset($this->buttons[$name])) {
            unset($this->buttons[$name]);
        }

        return $this;
    }

    public function getValue(string $fieldName): mixed
    {
        // the value lives on the row's field
        return $this->getFormRow($fieldName)->getField()?->getValue();
    }

    public function getFormRowNames(): array
    {
        $names = [];

        foreach ($this->fieldsets as $fieldset) {
            foreach ($fieldset->getFormRows() as $field) {
                $names[] = $field->getName();
            }
        }

        foreach ($this->formRows as $field) {
            $names[] = $field->getName();
        }

        return $names;
    }

    public function setFieldsetsOrder(array $names = []): static
    {
        array_unshift($names, 'main');
        $names[] = 'captcha';

        foreach (array_keys($this->fieldsets) as $nameCurrent) {
            $names[] = $nameCurrent;
        }

        $names = array_unique($names);

        $fieldsets = [];
        foreach ($names as $name) {
            if (isset($this->fieldsets[$name])) {
                $fieldsets[$name] = $this->getFieldset($name);
            }
        }

        $this->fieldsets = $fieldsets;
        return $this;
    }

    public function toData(): array
    {
        $data = parent::toData();

        $data['name'] = $this->getName();
        $data['prefix'] = $this->prefix;
        $data['csrf'] = $this->csrf;
        $data['captcha'] = $this->captcha;

        if ($this->fieldsets) {
            $data['fieldsets'] = $this->renderFieldsets();
        }

        if ($this->formRows) {
            $data['fields'] = $this->renderFields();
        }

        if ($this->buttons) {
            $data['buttons'] = $this->renderButtons();
        }

        return $data;
    }

    protected function populate(): void
    {
        $this->makeFormFieldset('main');
    }

    protected function onAfterPopulate(): void {}

    protected function onFillValues(): void
    {
        foreach ($this->fieldsets as $fieldset) {
            foreach ($fieldset->getFormRows() as $field) {
                $field->onFillValues($this->data);
            }
        }

        foreach ($this->formRows as $field) {
            $field->onFillValues($this->data);
        }
    }

    protected function onPrepare(): void
    {
        foreach ($this->fieldsets as $fieldset) {
            if (false === $fieldset->onPrepare()) {
                $this->removeFieldset($fieldset->getName());
            }
        }

        // hidden rows are dropped from the hidden list itself: removeFormRow() would
        // look in the fieldsets first and drop a visible row of the same name
        foreach ($this->formRows as $name => $field) {
            if (false === $field->onPrepare()) {
                unset($this->formRows[$name]);
            }
        }
    }

    protected function renderAttrs(): array
    {
        if (true === $this->wide) {
            array_unshift($this->styles, 'wide');
        }

        if (true === $this->vertical) {
            array_unshift($this->styles, 'vertical');
        }

        $this->addDataAttr('id', $this->getName());

        $attrs = parent::renderAttrs();

        $attrs['action'] = $this->action;
        $attrs['method'] = $this->method;
        $attrs['name'] = $this->getName();

        if (true === $this->multipart) {
            $attrs['enctype'] = 'multipart/form-data';
        }

        return $attrs;
    }

    /**
     * Keyed by name: the positioned fieldsets first, by position (ties in their
     * current order), then the others in their current order. Each fieldset is
     * built once (it used to be built twice and its position ignored).
     */
    protected function renderFieldsets(): array
    {
        $order = [];
        $index = 0;
        foreach ($this->fieldsets as $name => $fieldset) {
            $position = $fieldset->getPosition();
            $order[$name] = [0 === $position ? \PHP_INT_MAX : $position, $index++];
        }

        uasort($order, static fn(array $a, array $b): int => $a <=> $b);

        $fieldsets = [];
        foreach (array_keys($order) as $name) {
            $fieldsets[$this->fieldsets[$name]->getName()] = $this->fieldsets[$name]->toData();
        }

        return $fieldsets;
    }

    protected function renderFields(): array
    {
        $fieldrows = [];
        foreach ($this->formRows as $field) {
            $fieldrows[$field->getName()] = $field->toData();
        }
        return $fieldrows;
    }

    protected function renderButtons(): array
    {
        $buttons = [];
        foreach ($this->buttons as $button) {
            $buttons[$button->getName()] = $button->toData();
        }
        return $buttons;
    }
}
