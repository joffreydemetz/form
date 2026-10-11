<?php

declare(strict_types=1);

namespace JDZ\Form\Field;

use JDZ\Form\FormData;
use JDZ\Form\InputField;
use Carbon\Carbon;

/**
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 * @todo check if max > min
 */
class Date extends InputField
{
    public string $type = 'date';
    public string $pattern = '[0-9]{4}-[0-9]{2}-[0-9]{2}';
    public string $min = '';
    public string $max = '';
    protected string $tz = 'UTC';
    protected string $formatInput = 'Y-m-d';
    protected string $formatOutput = 'Y-m-d';
    protected string $formatReadable = 'd/m/Y';

    public function __construct(string $name, array $config = [])
    {
        if (!empty($config['tz'])) {
            $this->setTimezone($config['tz']);
        }

        parent::__construct($name, $config);
    }

    public function init(): void
    {
        parent::init();

        $this->addFilter(
            new \JDZ\Form\Filter\DateFilter([
                'format' => $this->formatInput,
            ])
        );
    }

    public function setTimezone(string $tz): static
    {
        $this->tz = $tz;
        return $this;
    }

    public function setMin(string $min): static
    {
        $this->min = $this->sanitizeInputValueDate($min);
        return $this;
    }

    public function setMax(string $max): static
    {
        $this->max = $this->sanitizeInputValueDate($max);
        return $this;
    }

    public function setValue(mixed $value): static
    {
        return parent::setValue($this->sanitizeInputValueDate($value));
    }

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

    public function toStatic(): string
    {
        return $this->readableValue();
    }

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
