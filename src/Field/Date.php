<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\FormData;
use JDZ\Form\InputField;
use Carbon\Carbon;

/**
 * An <input type="date">. The value is stored in `formatInput` ("Y-m-d"),
 * rendered in `formatOutput` and shown as static text in `formatReadable` ("d/m/Y").
 *
 * The subclasses (Datetime, Month, Week, Year) change the formats and read what
 * their own input posts.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 * @todo check if max > min
 */
class Date extends InputField
{
    public protected(set) string $type = 'date';
    public protected(set) string $pattern = '[0-9]{4}-[0-9]{2}-[0-9]{2}';
    public protected(set) string $min = '';
    public protected(set) string $max = '';
    protected string $tz = 'UTC';
    protected string $formatInput = 'Y-m-d';
    protected string $formatOutput = 'Y-m-d';
    protected string $formatReadable = 'd/m/Y';

    /**
     * @param array{tz?: string} $config `tz`: the timezone the value is rendered in (UTC by default)
     */
    public function __construct(string $name, array $config = [])
    {
        if (!empty($config['tz'])) {
            $this->setTimezone($config['tz']);
        }

        parent::__construct($name);
    }

    /**
     * {@inheritDoc}
     *
     * Adds a DateFilter in the stored format.
     */
    public function init(): void
    {
        parent::init();

        $this->addFilter(
            new \JDZ\Form\Filter\DateFilter([
                'format' => $this->formatInput,
            ]),
        );
    }

    /**
     * The timezone the value is read in when rendered or shown (a name such as
     * "Europe/Paris"); UTC by default.
     */
    public function setTimezone(string $tz): static
    {
        $this->tz = $tz;
        return $this;
    }

    /**
     * The `min` attribute, in the stored format; a value that does not parse gives none.
     */
    public function setMin(string $min): static
    {
        $this->min = $this->sanitizeInputValueDate($min);
        return $this;
    }

    /**
     * The `max` attribute, in the stored format; a value that does not parse gives none.
     */
    public function setMax(string $max): static
    {
        $this->max = $this->sanitizeInputValueDate($max);
        return $this;
    }

    /**
     * Stores the value in the stored format. It reads that format, or what the field's
     * input posts (see the subclasses); null, an unparsable string or a zero date
     * ("0000-00-00", "1000-01-01") gives ''. An out-of-range day rolls over ("2024-02-30"
     * gives "2024-03-01").
     *
     * @param mixed $value a number is read as its text; another type gives ''
     */
    public function setValue(mixed $value): static
    {
        return parent::setValue($this->sanitizeInputValueDate(\is_scalar($value) && !\is_bool($value) ? (string) $value : null));
    }

    /**
     * {@inheritDoc}
     *
     * Adds a DateRule first, on the stored format, unless a 'date' rule is set (a
     * TimeRule, unless a 'time' rule is set, for a field of type 'time').
     */
    public function validate(FormData $data): bool
    {
        if ('time' === $this->type) {
            if (!isset($this->rules['time'])) {
                $this->addRule(new \JDZ\Form\Rule\TimeRule($this->errorMessage));
            }
        } else {
            if (!isset($this->rules['date'])) {
                // the rule reads the data, which holds the STORED format (a month
                // is "2024-06-01", a week its monday): the input's HTML pattern
                // described what the browser posts, and was not anchored
                $rule = new \JDZ\Form\Rule\DateRule($this->errorMessage);
                $rule->setPattern($this->storedPattern());
                $this->addRule($rule);
            }
        }

        return parent::validate($data);
    }

    /**
     * The date in `formatReadable` ("d/m/Y"); '' when there is none.
     */
    public function toStatic(): string
    {
        return $this->readableValue();
    }

    /**
     * Renders `value`, `min` and `max` in `formatOutput`, the format the input reads.
     */
    protected function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        $attrs['value'] = $this->sanitizeOutputValueDate($this->value);

        if ('' !== $this->min) {
            $attrs['min'] = $this->sanitizeOutputValueDate($this->min);
        }

        if ('' !== $this->max) {
            $attrs['max'] = $this->sanitizeOutputValueDate($this->max);
        }

        return $attrs;
    }

    /**
     * An anchored regex of formatInput ("Y-m-d H:i:s" -> ^[0-9]{4}-[0-9]{2}-…$).
     */
    protected function storedPattern(): string
    {
        $tokens = ['Y' => '[0-9]{4}', 'm' => '[0-9]{2}', 'd' => '[0-9]{2}', 'H' => '[0-9]{2}', 'i' => '[0-9]{2}', 's' => '[0-9]{2}'];
        $pattern = '';

        foreach (str_split($this->formatInput) as $char) {
            $pattern .= $tokens[$char] ?? preg_quote($char, '/');
        }

        return '^' . $pattern . '$';
    }

    /**
     * The value in the stored format; '' for nothing, a zero date or a value that does
     * not parse in that format.
     */
    protected function sanitizeInputValueDate(?string $value): ?string
    {
        if ($value) {
            if (preg_match("/^(0000-00-00|1000-01-01).*$/", $value)) {
                $value = '';
            } else {
                // an unparsable value is no value: Carbon throws rather than returning false
                try {
                    $value = Carbon::createFromFormat($this->formatInput, $value)->format($this->formatInput);
                } catch (\InvalidArgumentException $e) {
                    $value = '';
                }
            }
        } else {
            $value = '';
        }

        return $value;
    }

    /**
     * A stored value in `formatOutput`, read in the field's timezone; '' for a zero
     * date, the value as it is when empty.
     */
    protected function sanitizeOutputValueDate(?string $value): ?string
    {
        if ($value) {
            if (preg_match("/^(0000-00-00|1000-01-01).*$/", $value)) {
                $value = '';
            } else {
                $date = Carbon::createFromFormat($this->formatInput, $value, $this->tz);
                $value = $date->format($this->formatOutput);
            }
        }

        return $value;
    }

    /**
     * The value in `formatReadable`, read in the field's timezone; '' for no value or a zero date.
     */
    protected function readableValue(): string
    {
        if ($this->value && !preg_match("/^(0000-00-00|1000-01-01).*$/", $this->value)) {
            $date = Carbon::createFromFormat($this->formatInput, $this->value, $this->tz);
            $value = $date->format($this->formatReadable);
        } else {
            $value = '';
        }

        return $value;
    }
}
