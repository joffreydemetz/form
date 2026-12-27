<?php

declare(strict_types=1);

namespace JDZ\Form\Contract;

use JDZ\Form\FormData;
use JDZ\Form\FormValidationError;

/**
 * A form control: it holds a value, filters and validates it against the
 * submitted FormData, and turns itself into renderer data.
 *
 * Implemented by Field; a FormRow and an Inputgroup work with their fields
 * through this contract.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface FieldInterface
{
    /**
     * The name the value is read under in the FormData (and posted under, unless a prefix wraps it).
     */
    public function getName(): string;

    /**
     * Whether the field holds no value: '' or null for a plain field, no selected
     * option for a select. "0" is a value.
     */
    public function isEmpty(): bool;

    /**
     * Whether an empty value fails the validation.
     */
    public function isRequired(): bool;

    /**
     * Whether the field is left out of the data and rendered as text.
     */
    public function isDisabled(): bool;

    /**
     * Whether the field is posted as a list (see withArrayName()).
     */
    public function hasArrayName(): bool;

    /**
     * The errors of the last validate().
     *
     * @return list<FormValidationError>
     */
    public function getErrors(): array;

    /**
     * Stores the value; an immutable field keeps the one it has.
     *
     * What is accepted depends on the field:
     * - a plain field (text, email, hidden…) stores any value as given;
     * - a Number takes null or a blank string as no number (null), anything else is cast
     *   to int (float when the field is float or decimal), made positive when unsigned
     *   and clamped to min / max;
     * - a Date (Datetime, Month, Week, Year) takes a string in its stored format or in
     *   what its input posts ("2024-06", "2024-W24", "2024-06-15T10:30"), or null; null,
     *   an unparsable string or a zero date ("0000-00-00", "1000-01-01") stores ''; a
     *   number is read as its string (a Year column read as an int), another type stores '';
     * - a Time takes "9:30", "09:30" or "18:00:00" and stores "HH:MM"; anything else,
     *   a non-string included, stores null;
     * - a Color takes "#rrggbb" or null; anything else stores '';
     * - a select takes a value or a list, and a multiple select also a comma-separated
     *   string; null, '' and [] select nothing;
     * - a Checkbox is immutable: its value is set with setCheckboxValue().
     */
    public function setValue(mixed $value): static;

    /**
     * The value as stored, after the field's own conversion (see setValue()); null when none is set.
     */
    public function getValue(): mixed;

    /**
     * The position among the rows of its container; 0 when it has none.
     */
    public function getPosition(): int;

    /**
     * Takes the field's value from the data (its default when the data has none)
     * and writes it back, so the data holds what the field holds. A list is read as no
     * value unless the field takes one (see withArrayName()).
     */
    public function onFillValues(FormData $data): void;

    /**
     * Runs the field's rules against the data. The errors of the run replace those of
     * the previous one; a disabled field is erased from the data and passes.
     *
     * @return bool true when no rule failed
     */
    public function validate(FormData $data): bool;

    /**
     * Wraps the posted name: prefix "user" posts the field "email" as user[email].
     */
    public function setPrefix(string $prefix): static;

    /**
     * Cleans the field's value in the data with each of its filters, which also set
     * the field's value. A disabled field is erased from the data instead.
     */
    public function filter(FormData $data): static;

    /**
     * Posts the field as a list: "[]" is added to its name.
     */
    public function withArrayName(bool $withArrayName = true): static;

    /**
     * A required field fails validation when it is empty; rendered with the `required` attribute.
     */
    public function withRequired(bool $required = true): static;

    /**
     * A disabled field is neither filtered nor validated (it is erased from the data),
     * and renders as static text.
     */
    public function withDisabled(bool $disabled = true): static;

    /**
     * Rendered with the `readonly` attribute; the value is still filtered and validated.
     */
    public function withReadonly(bool $readonly = true): static;

    /**
     * Drops every rule set so far. The rules a field type adds when it validates
     * (email, url, date…) and the required check still apply.
     */
    public function noRules(): static;

    /**
     * Adds an aria-* attribute; the key goes without its "aria-" prefix.
     *
     * @param mixed $value
     */
    public function addAriaAttr(string $key, mixed $value): static;

    /**
     * The value as plain text, for a disabled or static row: the readable date, the
     * selected option texts, the placeholder of an empty input. Not escaped.
     */
    public function toStatic(): string;

    /**
     * The field as its renderer consumes it: `renderer`, `attrs`, `name`, the value and
     * the type's own keys. Every value is raw: the renderer escapes it.
     *
     * @return array<string, mixed>
     */
    public function toData(): array;
}
