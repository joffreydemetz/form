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

/**
 * A form: fieldsets of rows (the 'main' one made by populate()), the rows outside
 * any fieldset (the hidden ones), the buttons and the FormData.
 *
 * Extend it and add the rows in populate(); the hooks onBeforeInit() and
 * onAfterPopulate() run around it.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Form extends Element implements FormInterface
{
    protected string $renderer = 'form';
    protected string $prefix = '';
    protected string $action = '';
    protected string $method = FormInterface::METHOD_POST;
    protected bool $multipart = false;
    protected bool $vertical = true;
    protected bool $wide = false;
    /** @var list<FormValidationError> */
    protected array $errors = [];
    /** @var array<string, FormFieldsetInterface> */
    protected array $fieldsets = [];
    /** @var array<string, FormRowInterface> */
    protected array $formRows = [];
    /** @var array<string, FormButton> */
    protected array $buttons = [];
    protected FormData $data;

    protected bool $csrf = false;
    protected bool $captcha = false;

    /**
     * @param string $name the form's `name` attribute and `data-id`
     */
    public function __construct(string $name)
    {
        $this->setName($name);
    }

    /**
     * {@inheritDoc}
     */
    public function getPrefix(): string
    {
        return $this->prefix;
    }

    /**
     * {@inheritDoc}
     */
    public function getAction(): string
    {
        return $this->action;
    }

    /**
     * {@inheritDoc}
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * {@inheritDoc}
     */
    public function isMultipart(): bool
    {
        return $this->multipart;
    }

    /**
     * {@inheritDoc}
     */
    public function isVertical(): bool
    {
        return $this->vertical;
    }

    /**
     * {@inheritDoc}
     */
    public function isWide(): bool
    {
        return $this->wide;
    }

    /**
     * {@inheritDoc}
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * The fieldsets, keyed by name, in their current order.
     *
     * @return array<string, FormFieldsetInterface>
     */
    public function getFieldsets(): array
    {
        return $this->fieldsets;
    }

    /**
     * The rows outside any fieldset (the hidden ones), keyed by name.
     *
     * @return array<string, FormRowInterface>
     */
    public function getFormRows(): array
    {
        return $this->formRows;
    }

    /**
     * The buttons, keyed by name.
     *
     * @return array<string, FormButton>
     */
    public function getButtons(): array
    {
        return $this->buttons;
    }

    /**
     * {@inheritDoc}
     *
     * Read before init() or setData(), it throws an Error: the data is not set yet.
     */
    public function getData(): FormData
    {
        return $this->data;
    }

    /**
     * {@inheritDoc}
     */
    public function usesCsrf(): bool
    {
        return $this->csrf;
    }

    /**
     * {@inheritDoc}
     */
    public function usesCaptcha(): bool
    {
        return $this->captcha;
    }

    /**
     * {@inheritDoc}
     */
    public function withCaptcha(bool $captcha = true): static
    {
        $this->captcha = $captcha;
        return $this;
    }

    /**
     * A hook, run first by init(), before the data is set. Empty here.
     */
    protected function onBeforeInit(FormData $data): void {}

    /**
     * {@inheritDoc}
     *
     * In order: onBeforeInit(), setData(), populate(), onAfterPopulate(), the rows
     * filled from the data, onPrepare(); then the fieldsets are ordered 'main' first
     * and 'captcha' last.
     */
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

    /**
     * {@inheritDoc}
     */
    public function submit(): bool
    {
        $this->filter();
        $this->validate();
        return count($this->errors) === 0;
    }

    /**
     * {@inheritDoc}
     */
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

    /**
     * {@inheritDoc}
     */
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

    /**
     * {@inheritDoc}
     */
    public function setData(FormData $data): static
    {
        $this->data = $data;
        return $this;
    }

    /**
     * Rendered as `prefix` in the data; the rows take their own prefix.
     */
    public function setPrefix(string $prefix): static
    {
        $this->prefix = $prefix;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setAction(string $action): static
    {
        $this->action = $action;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setMethod(string $method = FormInterface::METHOD_POST): static
    {
        $this->method = $method;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withCsrf(bool $csrf = true): static
    {
        $this->csrf = $csrf;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withMultipart(bool $multipart = true): static
    {
        $this->multipart = $multipart;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withVertical(bool $vertical = true): static
    {
        $this->vertical = $vertical;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withWide(bool $wide = true): static
    {
        $this->wide = $wide;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function makeFormFieldset(string $name): FormFieldsetInterface
    {
        if ($this->hasFieldset($name)) {
            return $this->getFieldset($name);
        }

        return $this->addFieldset(new FormFieldset($name));
    }

    /**
     * {@inheritDoc}
     */
    public function getFieldset(string $name): FormFieldsetInterface
    {
        if (!isset($this->fieldsets[$name])) {
            throw new FormException('Fieldset ' . $this->getName() . '.' . $name . ' not found');
        }

        return $this->fieldsets[$name];
    }

    /**
     * {@inheritDoc}
     */
    public function addFieldset(FormFieldsetInterface $fieldset): FormFieldsetInterface
    {
        $name = $fieldset->getName();
        if (!isset($this->fieldsets[$name])) {
            $this->fieldsets[$name] = $fieldset;
        }

        return $this->getFieldset($name);
    }

    /**
     * {@inheritDoc}
     */
    public function hasFieldset(string $name): bool
    {
        return isset($this->fieldsets[$name]);
    }

    /**
     * {@inheritDoc}
     */
    public function removeFieldset(string $name): static
    {
        if (isset($this->fieldsets[$name])) {
            unset($this->fieldsets[$name]);
        }

        return $this;
    }

    /**
     * The row of that name, looked up in every fieldset then among the rows outside
     * them; a new FormRow is added otherwise, to the named fieldset ('main' when none
     * is named).
     *
     * @throws FormException when the row is new and the fieldset does not exist
     */
    public function makeFormRow(string $name, string $fieldsetName = ''): FormRowInterface
    {
        try {
            return $this->getFormRow($name);
        } catch (\Exception $e) {
        }

        return $this->addFormRow(new FormRow($name), $fieldsetName);
    }

    /**
     * The row of that name: in the named fieldset, or in any fieldset when none is
     * named; then among the rows outside the fieldsets.
     *
     * @throws FormException when the named fieldset does not exist, or no row has that name
     */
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

    /**
     * Adds the row to the named fieldset; with no name, to 'main', or outside the
     * fieldsets for a 'form.hidden' row. When a row of that name is already there,
     * it is kept and returned.
     *
     * @return FormRowInterface the row stored under that name
     *
     * @throws FormException when the fieldset does not exist
     */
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

    /**
     * Whether the form has a row of that name: in the named fieldset (false when it
     * does not exist), or anywhere when none is named.
     */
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

    /**
     * Removes the row of that name: from the named fieldset; with no name, from the
     * first fieldset that has it, else from the rows outside them. An unknown name is ignored.
     *
     * @throws FormException when the named fieldset does not exist
     */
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

    /**
     * The button of that name.
     *
     * @throws FormException when the form has no button of that name
     */
    public function getButton(string $name): FormButton
    {
        if (!isset($this->buttons[$name])) {
            throw new FormException('Button ' . $this->getName() . '.' . $name . ' not found');
        }

        return $this->buttons[$name];
    }

    /**
     * Adds the button. When one of that name is already there, it is kept and returned.
     *
     * @return FormButton the button stored under that name
     */
    public function addButton(FormButton $button): FormButton
    {
        $name = $button->getName();
        if (!isset($this->buttons[$name])) {
            $this->buttons[$name] = $button;
        }

        return $this->getButton($name);
    }

    /**
     * Whether the form has a button of that name.
     */
    public function hasButton(string $name): bool
    {
        return isset($this->buttons[$name]);
    }

    /**
     * Removes the button of that name; an unknown name is ignored.
     */
    public function removeButton(string $name): static
    {
        if (isset($this->buttons[$name])) {
            unset($this->buttons[$name]);
        }

        return $this;
    }

    /**
     * The value of the named row's field; null when the row has no field.
     *
     * @throws FormException when the form has no row of that name
     */
    public function getValue(string $fieldName): mixed
    {
        // the value lives on the row's field
        return $this->getFormRow($fieldName)->getField()?->getValue();
    }

    /**
     * The names of every row: the fieldsets' rows first, then those outside them.
     *
     * @return list<string>
     */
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

    /**
     * Orders the fieldsets: 'main' first, then the listed ones, then 'captcha', then
     * the others in their current order. Unknown names are skipped.
     *
     * @param list<string> $names
     */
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
                $fieldsets[$name] = $this->fieldsets[$name];
            }
        }

        $this->fieldsets = $fieldsets;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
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

    /**
     * Adds the rows; called by init(). Makes the 'main' fieldset here: an override
     * calls the parent first, or makes 'main' itself.
     */
    protected function populate(): void
    {
        $this->makeFormFieldset('main');
    }

    /**
     * A hook, run by init() right after populate(). Empty here.
     */
    protected function onAfterPopulate(): void {}

    /**
     * Fills every row from the data: its default when the data has no value for it.
     */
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

    /**
     * Prepares every row; a fieldset left without a row is removed, and a row whose
     * onPrepare() returns false is dropped.
     */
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

    /**
     * Adds the `vertical` and `wide` classes, `data-id`, `action`, `method`, `name`,
     * and `enctype` for a multipart form.
     */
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

    /**
     * The rows outside any fieldset, as renderer data keyed by name.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function renderFields(): array
    {
        $fieldrows = [];
        foreach ($this->formRows as $field) {
            $fieldrows[$field->getName()] = $field->toData();
        }
        return $fieldrows;
    }

    /**
     * The buttons, as renderer data keyed by name.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function renderButtons(): array
    {
        $buttons = [];
        foreach ($this->buttons as $button) {
            $buttons[$button->getName()] = $button->toData();
        }
        return $buttons;
    }
}
