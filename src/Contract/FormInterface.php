<?php

declare(strict_types=1);

namespace JDZ\Form\Contract;

use JDZ\Form\FormData;
use JDZ\Form\Contract\FormFieldsetInterface;

/**
 * A form: its fieldsets of rows, the rows outside any fieldset (the hidden ones),
 * its buttons and the FormData it is filled from.
 *
 * The flow: init() with the submitted (or stored) data, then submit() to filter
 * and validate, then toData() to render.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface FormInterface
{
    public const METHOD_POST = 'POST';
    public const METHOD_GET = 'GET';

    /**
     * Builds the form on the data: the rows are added, filled from the data and
     * prepared; fieldsets left without a row are removed.
     */
    public function init(FormData $data): void;

    /**
     * Filters then validates every row.
     *
     * @return bool true when no row has an error
     */
    public function submit(): bool;

    /**
     * Filters every row: the data and the fields hold the cleaned values.
     */
    public function filter(): void;

    /**
     * Validates every row; the errors replace those of the previous call (see getErrors()).
     */
    public function validate(): void;

    /**
     * The form's name, rendered as its `name` attribute and `data-id`.
     */
    public function getName(): string;

    /**
     * The form's prefix; '' for none. The form does not pass it to its rows.
     */
    public function getPrefix(): string;

    /**
     * The `action` attribute; '' posts to the current URL.
     */
    public function getAction(): string;

    /**
     * The `method` attribute, FormInterface::METHOD_POST by default.
     */
    public function getMethod(): string;

    /**
     * Whether the form is sent as multipart/form-data (needed for a file input).
     */
    public function isMultipart(): bool;

    /**
     * Whether the form has the `vertical` class (labels above the fields); true by default.
     */
    public function isVertical(): bool;

    /**
     * Whether the form has the `wide` class.
     */
    public function isWide(): bool;

    /**
     * The errors of the last validation, row by row, each prefixed with its row's label.
     *
     * @return list<\JDZ\Form\FormValidationError|string>
     */
    public function getErrors(): array;

    /**
     * The data the form was initialised (or set) with: the filtered values after a submit.
     */
    public function getData(): FormData;

    /**
     * Whether the template adds a CSRF token (`csrf` in the data).
     */
    public function usesCsrf(): bool;

    /**
     * Whether the template adds a captcha (`captcha` in the data).
     */
    public function usesCaptcha(): bool;

    /**
     * Has the template add a captcha (`captcha` in the data); the form does not verify it.
     */
    public function withCaptcha(bool $captcha = true): static;

    /**
     * The data the rows are filled from, filtered and validated against.
     */
    public function setData(FormData $data): static;

    /**
     * The `action` attribute; '' posts to the current URL.
     */
    public function setAction(string $action): static;

    /**
     * The `method` attribute: FormInterface::METHOD_POST or FormInterface::METHOD_GET.
     */
    public function setMethod(string $method): static;

    /**
     * Has the template add a CSRF token (`csrf` in the data); the form does not verify it.
     */
    public function withCsrf(bool $csrf = true): static;

    /**
     * Sends the form as multipart/form-data (needed for a file input).
     */
    public function withMultipart(bool $multipart = true): static;

    /**
     * The `vertical` class: labels above the fields.
     */
    public function withVertical(bool $vertical = true): static;

    /**
     * The `wide` class.
     */
    public function withWide(bool $wide = true): static;

    /**
     * The form as its renderer consumes it: `renderer`, `attrs`, `name`, `prefix`,
     * `csrf`, `captcha`, and `fieldsets`, `fields` (the rows outside any fieldset)
     * and `buttons` when there are some.
     *
     * @return array<string, mixed>
     */
    public function toData(): array;

    /**
     * The fieldset of that name, added first when the form has none.
     */
    public function makeFormFieldset(string $name): FormFieldsetInterface;

    /**
     * The fieldset of that name. Form throws rather than returning null.
     *
     * @throws \JDZ\Form\Exception\FormException when the form has no fieldset of that name
     */
    public function getFieldset(string $name): ?FormFieldsetInterface;

    /**
     * Adds the fieldset. When one of that name is already there, it is kept and
     * returned, and the given one is ignored.
     *
     * @return FormFieldsetInterface the fieldset stored under that name
     */
    public function addFieldset(FormFieldsetInterface $fieldset): FormFieldsetInterface;

    /**
     * Whether the form has a fieldset of that name.
     */
    public function hasFieldset(string $name): bool;

    /**
     * Removes the fieldset of that name, with its rows; an unknown name is ignored.
     */
    public function removeFieldset(string $name): static;

    /**
     * The row of that name, looked up in every fieldset then among the rows outside
     * them; a new FormRow is added to the 'main' fieldset when there is none.
     *
     * @throws \JDZ\Form\Exception\FormException when the row is new and the fieldset is missing
     */
    public function makeFormRow(string $name): FormRowInterface;

    /**
     * The row of that name, looked up in every fieldset then among the rows outside
     * them. Form throws rather than returning null.
     *
     * @throws \JDZ\Form\Exception\FormException when the form has no row of that name
     */
    public function getFormRow(string $name): ?FormRowInterface;

    /**
     * Adds the row to the 'main' fieldset; a 'form.hidden' row stays outside the
     * fieldsets. When a row of that name is already there, it is kept and returned.
     *
     * @return FormRowInterface the row stored under that name
     *
     * @throws \JDZ\Form\Exception\FormException when the fieldset does not exist
     */
    public function addFormRow(FormRowInterface $field): FormRowInterface;

    /**
     * Whether the form has a row of that name, in a fieldset or outside them.
     */
    public function hasFormRow(string $name): bool;

    /**
     * Removes the row of that name: the first one found in a fieldset, else the one
     * outside them. An unknown name is ignored.
     */
    public function removeFormRow(string $name): static;
}
