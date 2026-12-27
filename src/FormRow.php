<?php

declare(strict_types=1);

namespace JDZ\Form;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Contract\FormFieldsetInterface;
use JDZ\Form\Contract\FormRowInterface;
use JDZ\Renderer\Element;

/**
 * A form row: a label, a tip, the field it wraps and the errors of its last
 * validation, rendered by the `form.field` template.
 *
 * The row's flags (prefix, array name, required, disabled, readonly) are passed
 * down to its field before it is filtered, validated or rendered; a row without
 * a visible label gives its label text to the field as aria-label.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class FormRow extends Element implements FormRowInterface
{
    protected string $uid = '';
    protected string $prefix = '';
    protected string $labelText = '';
    protected string $tip = '';
    protected string $fieldContainerClass = 'form-field';
    protected bool $label = true;
    protected bool $tipOnTop = false;
    protected bool $required = false;
    protected bool $disabled = false;
    protected bool $readonly = false;
    protected bool $static = false;
    protected bool $labelOnTop = false;
    protected bool $arrayName = false;
    protected bool $offset = false;
    protected array $errors = [];
    protected ?FormFieldsetInterface $fieldset = null;
    protected ?FieldInterface $field = null;

    protected string $renderer = 'form.field';

    /**
     * @param string $name the key the row is stored under in its fieldset or form
     */
    public function __construct(string $name)
    {
        $this->setName($name);
    }

    /**
     * {@inheritDoc}
     */
    public function getRenderer(): string
    {
        return $this->renderer;
    }

    /**
     * {@inheritDoc}
     */
    public function getUid(): string
    {
        return $this->uid;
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
    public function getLabelText(): string
    {
        return $this->labelText;
    }

    /**
     * {@inheritDoc}
     */
    public function getTip(): string
    {
        return $this->tip;
    }

    /**
     * {@inheritDoc}
     */
    public function hasLabel(): bool
    {
        return $this->label;
    }

    /**
     * {@inheritDoc}
     */
    public function isRequired(): bool
    {
        return $this->required;
    }

    /**
     * {@inheritDoc}
     */
    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    /**
     * {@inheritDoc}
     */
    public function isReadonly(): bool
    {
        return $this->readonly;
    }

    /**
     * {@inheritDoc}
     */
    public function isStatic(): bool
    {
        return $this->static;
    }

    /**
     * {@inheritDoc}
     */
    public function isLabelOnTop(): bool
    {
        return $this->labelOnTop;
    }

    /**
     * {@inheritDoc}
     */
    public function hasArrayName(): bool
    {
        return $this->arrayName;
    }

    /**
     * {@inheritDoc}
     */
    public function hasOffset(): bool
    {
        return $this->offset;
    }

    /**
     * {@inheritDoc}
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * {@inheritDoc}
     */
    public function getFieldset(): ?FormFieldsetInterface
    {
        return $this->fieldset;
    }

    /**
     * {@inheritDoc}
     */
    public function getField(): ?FieldInterface
    {
        return $this->field;
    }

    /**
     * {@inheritDoc}
     */
    public function setFieldset(FormFieldsetInterface $fieldset): static
    {
        $this->fieldset = $fieldset;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setLabelText(string $labelText): static
    {
        $this->labelText = $labelText;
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
     * {@inheritDoc}
     */
    public function setTip(string $tip = ''): static
    {
        $this->tip = $tip;
        return $this;
    }

    /**
     * The field the row wraps; null removes it.
     */
    public function setField(?FieldInterface $field = null): static
    {
        $this->field = $field;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setValue($value): static
    {
        if ($this->field) {
            $this->field->setValue($value);
        }
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setPosition(int $position): static
    {
        parent::setPosition($position);
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setFormRowPosition(int|string $position, string $direction = 'before'): static
    {
        // outside a fieldset there is nothing to order, like the After/Before helpers
        if ($this->fieldset) {
            $this->fieldset->setFormRowPosition($this->getName(), $position, $direction);
        }
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setFormRowPositionAfter(string $offsetFieldName): static
    {
        if ($this->fieldset) {
            $this->fieldset->setFormRowPositionAfter($this->getName(), $offsetFieldName);
        }
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function setFormRowPositionBefore(string $offsetFieldName): static
    {
        if ($this->fieldset) {
            $this->fieldset->setFormRowPositionBefore($this->getName(), $offsetFieldName);
        }
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withOffset(bool $offset = true): static
    {
        $this->offset = $offset;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withLabel(bool $label = true): static
    {
        $this->label = $label;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function withLabelOnTop(bool $labelOnTop = true): static
    {
        $this->labelOnTop = $labelOnTop;
        return $this;
    }

    /**
     * Renders the tip before the field (the `tipBefore` class).
     */
    public function withTipOnTop(bool $tipOnTop = true): static
    {
        $this->tipOnTop = $tipOnTop;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Only true is passed down: withRequired(false) does not clear the field's own flag.
     */
    public function withRequired(bool $required = true): static
    {
        $this->required = $required;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Only true is passed down: withDisabled(false) does not clear the field's own flag.
     */
    public function withDisabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Only true is passed down: withReadonly(false) does not clear the field's own flag.
     */
    public function withReadonly(bool $readonly = true): static
    {
        $this->readonly = $readonly;
        return $this;
    }

    /**
     * Renders the value as text (`static` in the data); the row stays static through onPrepare().
     */
    public function withStatic(bool $static = true): static
    {
        $this->static = $static;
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
     * {@inheritDoc}
     */
    public function onFillValues(FormData $data): void
    {
        if ($this->field) {
            $this->field->onFillValues($data);
        }
    }

    /**
     * Makes the row static when it, or its field, is disabled. Always keeps the row.
     */
    public function onPrepare(): bool
    {
        // a row made static on purpose (withStatic()) stays static
        $this->static = true === $this->static
            || true === $this->disabled
            || ($this->field && true === $this->field->disabled);
        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function filter(FormData $data): static
    {
        if ($this->field) {
            $this->bubbleFieldConfig();

            $this->field->filter($data);
        }

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function validate(FormData $data): bool
    {
        // each validation starts clean, like Field::validate()
        $this->errors = [];

        if ($this->field) {
            $this->bubbleFieldConfig();

            if (false === $this->field->validate($data)) {
                $label = $this->labelText ? '<strong>' . $this->labelText . '</strong>: ' : '';
                foreach ($this->field->errors as $error) {
                    if ($error instanceof FormValidationError) {
                        $this->errors[] = new FormValidationError(
                            $error->code,
                            $label . $error->message,
                        );
                    } else {
                        $this->errors[] = $label . $error;
                    }
                }
                return false;
            }
        }

        return true;
    }

    /**
     * The row as its renderer consumes it: `renderer`, `attrs`, `name`, `field` (the
     * field's data, or null), `prefix`, and when set `static` (with `staticValue` for a
     * readonly row), `required`, `disabled`, `readonly`, `label` (or `offsetField`) and `tip`.
     *
     * @return array<string, mixed>
     */
    public function toData(): array
    {
        $this->bubbleFieldConfig();

        if (true === $this->labelOnTop) {
            $this->styles[] = 'label-on-top';
        }

        if (true === $this->required) {
            $this->styles[] = 'required';
        }

        if (true === $this->disabled) {
            $this->styles[] = 'disabled';
        }

        if (true === $this->readonly) {
            $this->styles[] = 'readonly';
        }

        $data = parent::toData();

        $data['name'] = $this->getName();

        if (true === $this->static) {
            $data['static'] = true;

            if (true === $this->readonly) {
                $data['staticValue'] = $this->toStatic();
            }
        }

        if (true === $this->required) {
            $data['required'] = true;
        }

        if (true === $this->disabled) {
            $data['disabled'] = true;
        }

        if (true === $this->readonly) {
            $data['readonly'] = true;
        }

        if (true === $this->label && '' !== $this->labelText) {
            $data['label'] = $this->labelText;
        } elseif (true === $this->offset) {
            $data['offsetField'] = true;
        }

        if ('' !== $this->tip) {
            $data['tip'] = $this->tip;
        }

        $data['field'] = $this->renderField();
        $data['prefix'] = $this->prefix;

        return $data;
    }

    /**
     * Passes the row's prefix, array name and true flags (required, disabled, readonly)
     * down to its field; without a visible label, the label text becomes its aria-label.
     */
    protected function bubbleFieldConfig(): void
    {
        if ($this->field) {
            if (true === $this->arrayName) {
                $this->field->withArrayName();
            }

            if ('' !== $this->prefix) {
                $this->field->setPrefix($this->prefix);
            }

            if (true === $this->required) {
                $this->field->withRequired($this->required);
            }

            if (true === $this->disabled) {
                $this->field->withDisabled($this->disabled);
            }

            if (true === $this->readonly) {
                $this->field->withReadonly($this->readonly);
            }

            if (false === $this->label) {
                if ('' !== $this->labelText) {
                    $this->field->addAriaAttr('label', $this->labelText);
                }
            }
        }
    }

    /**
     * The field's value as text; '' without a field.
     */
    protected function toStatic(): ?string
    {
        if ($this->field) {
            return $this->field->toStatic();
        }

        return '';
    }

    /**
     * Adds the classes `form-field` (the field container class), `static` and
     * `tipBefore` when they apply, and `data-id`.
     */
    protected function renderAttrs(): array
    {
        if (true === $this->tipOnTop) {
            array_unshift($this->styles, 'tipBefore');
        }

        if (true === $this->static) {
            array_unshift($this->styles, 'static');
        }

        if ('' !== $this->fieldContainerClass) {
            array_unshift($this->styles, $this->fieldContainerClass);
        }

        $this->addDataAttr('id', $this->getName());

        $attrs = parent::renderAttrs();

        return $attrs;
    }

    /**
     * The field's renderer data; null without a field.
     *
     * @return array<string, mixed>|null
     */
    protected function renderField(): ?array
    {
        return $this->field ? $this->field->toData() : null;
    }
}
