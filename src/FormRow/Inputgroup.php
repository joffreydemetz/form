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

class Inputgroup extends FormRow implements InputgroupFormRowInterface
{
    protected string $renderer = 'inputgroup';
    public array $parts = [];

    public function addPart(Span|FormButton|FieldInterface $part, ?string $uid = null): static
    {
        if (!$uid) {
            if (method_exists($part, 'getName')) {
                $uid = $part->getName();
            } else {
                $uid = \is_object($part) ? \spl_object_hash($part) : $part;
            }
        }
        $this->parts[$uid] = $part;
        return $this;
    }

    public function getPart(string $uid): Span|FormButton|FieldInterface
    {
        if (!isset($this->parts[$uid])) {
            throw new \RuntimeException('Part not found');
        }
        return $this->parts[$uid];
    }

    public function hasPart(string $uid): bool
    {
        return isset($this->parts[$uid]);
    }

    public function onFillValues(FormData $data): void
    {
        // each field part fills itself, like a plain field: its default applies
        foreach ($this->fieldParts() as $part) {
            $part->onFillValues($data);
        }
    }

    public function filter(FormData $data): static
    {
        foreach ($this->fieldParts() as $part) {
            $this->bubbleRowConfig($part);

            $part->filter($data);
        }

        return $this;
    }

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

    public function toData(): array
    {
        $this->addStyle('field-group');

        $data = parent::toData();

        $data['parts'] = $this->getParts();

        return $data;
    }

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
