<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\InputField;
use JDZ\Form\FormData;

/**
 * An <input type="number">: an int by default, a float or a fixed-decimals number
 * on demand; positive only unless withUnsigned(false). min and max clamp the value.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Number extends InputField
{
    public protected(set) string $type = 'number';
    public protected(set) string $errorMessage = 'Invalid number';
    public protected(set) bool $unsigned = true;
    public protected(set) bool $float = false;
    public protected(set) ?int $min = null;
    public protected(set) ?int $max = null;
    public protected(set) int|string|null $step = null;
    protected bool $decimal = false;
    protected int $decimals = 0;

    /**
     * {@inheritDoc}
     *
     * Adds an IntFilter, or a DecimalFilter (and float) for a decimal field: call
     * withDecimal() before the field is filtered.
     */
    public function init(): void
    {
        parent::init();

        if (true === $this->decimal) {
            $this->float = true;

            $this->addFilter(
                new \JDZ\Form\Filter\DecimalFilter([
                    'float' => $this->float,
                    'decimals' => $this->decimals,
                ]),
            );
        } else {
            $this->addFilter(
                new \JDZ\Form\Filter\IntFilter([
                    'unsigned' => $this->unsigned,
                    'float' => $this->float,
                ]),
            );
        }
    }

    /**
     * Keeps the number positive (its absolute value); true by default. Also raises a
     * negative min to 0, and updates the number filter when there is one.
     */
    public function withUnsigned(bool $unsigned = true): static
    {
        $this->unsigned = $unsigned;

        if ($unsigned && null !== $this->min && $this->min < 0) {
            $this->min = 0;
        }

        if ($filter = $this->numberFilter()) {
            $filter->config->set('unsigned', $this->unsigned);
        }

        return $this;
    }

    /**
     * Reads the value as a float rather than an int; updates the number filter when there is one.
     */
    public function withFloat(bool $float = true): static
    {
        $this->float = $float;

        if ($filter = $this->numberFilter()) {
            $filter->config->set('float', $this->float);
        }

        return $this;
    }

    /**
     * The `min` attribute; a lower value is raised to it. null for none.
     */
    public function setMin(?int $min): static
    {
        $this->min = $min;
        return $this;
    }

    /**
     * The `max` attribute; a higher value is lowered to it. null for none.
     */
    public function setMax(?int $max): static
    {
        $this->max = $max;
        return $this;
    }

    /**
     * A fixed count of decimals: the value is filtered by a DecimalFilter, as a float.
     */
    public function withDecimal(bool $decimal = true, int $decimals = 2): static
    {
        $this->decimal = $decimal;
        $this->decimals = $decimals;
        return $this;
    }

    /**
     * The `step` attribute ("any", 0.01, 5); null renders none. Not checked server side.
     */
    public function setStep(int|string|null $step): static
    {
        $this->step = $step;
        return $this;
    }

    /**
     * null or a blank string stores null (no number: a required field sees it empty);
     * anything else is cast to int (float for a float field), made positive when
     * unsigned and clamped to min / max.
     */
    public function setValue(mixed $value): static
    {
        // an empty submission is no number: 0 would pass a required check (D19)
        if (null === $value || (\is_string($value) && '' === \trim($value, " \n\r\t\v\0\f"))) {
            return parent::setValue(null);
        }

        if (true === $this->float) {
            $value = (float) $value;
        } else {
            $value = (int) $value;
        }

        if (true === $this->unsigned) {
            $value = abs($value);
        }

        if (null !== $this->min && $value < $this->min) {
            $value = $this->min;
        }

        if (null !== $this->max && $value > $this->max) {
            $value = $this->max;
        }

        return parent::setValue($value);
    }

    /**
     * {@inheritDoc}
     *
     * A submitted value out of min / max is first replaced in the data by the bound.
     */
    public function validate(FormData $data): bool
    {
        $submitted = $data->get($this->name);

        // the bounds clamp a number, not the absence of one
        if (null !== $submitted && '' !== $submitted) {
            if (null !== $this->min && $submitted < $this->min) {
                $data->set($this->name, $this->min);
            }

            if (null !== $this->max && $submitted > $this->max) {
                $data->set($this->name, $this->max);
            }
        }

        return parent::validate($data);
    }

    /**
     * Adds `min`, `max` and `step` when set.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        if (null !== $this->min) {
            $attrs['min'] = $this->min;
        }

        if (null !== $this->max) {
            $attrs['max'] = $this->max;
        }

        if (null !== $this->step) {
            $attrs['step'] = $this->step;
        }

        return $attrs;
    }

    /**
     * The int filter, or the decimal one of a decimal field (it extends IntFilter).
     */
    protected function numberFilter(): ?\JDZ\Form\Filter
    {
        return $this->getFilter('int') ?? $this->getFilter('decimal');
    }
}
