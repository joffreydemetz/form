<?php

declare(strict_types=1);

namespace JDZ\Form\FormRow;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Contract\InputgroupFormRowInterface;
use JDZ\Form\FormButton;
use JDZ\Form\FormData;
use JDZ\Form\FormRow;
use JDZ\Form\FormValidationError;
use JDZ\Renderer\Span;

/**
 * A row of several parts rendered as one group (the `field-group` class): fields,
 * text spans and buttons.
 *
 * Each field part is filled, filtered and validated like a plain row's field, with
 * the row's prefix and required flag; spans and buttons only render.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Inputgroup extends FormRow implements InputgroupFormRowInterface
{
    protected string $renderer = 'inputgroup';
    public array $parts = [];

    /**
     * {@inheritDoc}
     *
     * A part without a name (a Span) and no uid is keyed by its object id.
     */
    public function addPart(Span|FormButton|FieldInterface $part, ?string $uid = null): static
    {
        if (!$uid) {
            if (method_exists($part, 'getName')) {
                $uid = $part->getName();
            } else {
                // a Span or a button without a name: keyed by its object id
                $uid = 'part-' . \spl_object_id($part);
            }
        }
        $this->parts[$uid] = $part;
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function getPart(string $uid): Span|FormButton|FieldInterface
    {
        if (!isset($this->parts[$uid])) {
            throw new \RuntimeException('Part not found');
        }
        return $this->parts[$uid];
    }

    /**
     * {@inheritDoc}
     */
    public function hasPart(string $uid): bool
    {
        return isset($this->parts[$uid]);
    }

    /**
     * Fills each field part from the data; its default applies when the data has none.
     */
    public function onFillValues(FormData $data): void
    {
        // each field part fills itself, like a plain field: its default applies
        foreach ($this->fieldParts() as $part) {
            $part->onFillValues($data);
        }
    }

    /**
     * Filters each field part, with the row's prefix and required flag.
     */
    public function filter(FormData $data): static
    {
        foreach ($this->fieldParts() as $part) {
            $this->bubbleRowConfig($part);

            $part->filter($data);
        }

        return $this;
    }

    /**
     * Validates every field part, with the row's prefix and required flag. The errors
     * of the run replace those of the previous one, each prefixed with the label in bold.
     *
     * @return bool true when every field part is valid
     */
    public function validate(FormData $data): bool
    {
        // each validation starts clean, like FormRow::validate()
        $this->errors = [];

        $valid = true;
        $label = $this->labelText ? '<strong>' . $this->labelText . '</strong>: ' : '';

        foreach ($this->fieldParts() as $part) {
            $this->bubbleRowConfig($part);

            if (false === $part->validate($data)) {
                $valid = false;

                foreach ($part->errors as $error) {
                    if ($error instanceof FormValidationError) {
                        $this->errors[] = new FormValidationError(
                            $error->code,
                            $label . $error->message
                        );
                    } else {
                        $this->errors[] = $label . $error;
                    }
                }
            }
        }

        return $valid;
    }

    /**
     * {@inheritDoc}
     *
     * Adds the `field-group` class and `parts`: each part's data, in the order added.
     */
    public function toData(): array
    {
        $this->addStyle('field-group');

        $data = parent::toData();

        $data['parts'] = $this->getParts();

        return $data;
    }

    /**
     * Each part's renderer data, in the order added; the field parts get the row's
     * prefix and required flag first.
     *
     * @return list<array<string, mixed>>
     */
    public function getParts(): array
    {
        $parts = [];
        foreach ($this->parts as $part) {
            if ($part instanceof FieldInterface) {
                $this->bubbleRowConfig($part);
            }
            $parts[] = $part->toData();
        }

        return $parts;
    }

    /**
     * The fields among the parts: spans and buttons are neither filled, filtered nor validated.
     *
     * @return FieldInterface[]
     */
    private function fieldParts(): array
    {
        return array_filter($this->parts, static fn ($part): bool => $part instanceof FieldInterface);
    }

    /**
     * The row's prefix and required flag reach every field part, for rendering as for filter / validate.
     */
    private function bubbleRowConfig(FieldInterface $part): void
    {
        if ('' !== $this->prefix) {
            $part->setPrefix($this->prefix);
        }
        if (true === $this->required) {
            $part->withRequired();
        }
    }
}
