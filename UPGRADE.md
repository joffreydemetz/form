# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.3`: it runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.3` branch.

Code that builds a form with the setters, submits it and hands `toData()` to a template needs no change, except for the button icons (below).

### Requirements

- PHP 8.5 or later.
- `jdz/data` 3 and `jdz/htmlrenderer` 2: a `FormButton` gives its icon apart (`icon`), and `text` is plain text. A template that printed `button.text|raw` prints the icon itself: see the [upgrade guide of jdz/htmlrenderer](https://github.com/joffreydemetz/htmlrenderer/blob/master/UPGRADE.md).

### Properties are read-only from outside

`$field->required = true` is an `Error`. Reading is unchanged, and a subclass still writes its own.

| Written before | Use |
|---|---|
| `$field->uid = …` | `setUid()` |
| `$time->min = …`, `$time->max = …` | `setMin()`, `setMax()` |
| `$rule->name = …` | `setName()` |
| any other property | its setter: `withRequired()`, `setValue()`, `setText()`, `addFilter()`… |

### Posted lists

A list posted for a field that takes one value is an empty value. If you read a list from a plain field, say so: `withArrayName()` on the row or the field, or `withMultiple()` on a `Select`.

### Types

- `setValue(mixed $value)` and `clean(mixed $value): mixed`: an override without a type still fits.
- `Field::setDefault(string $default)`; `SelectField::addOption()` takes a `SelectFieldOption` or a `SelectFieldOptgroup`; the lists given to `setOptions()` and `Checkboxes::setList()` hold objects only.
- `Field::__construct(string $name)`: the `$config` parameter was unused. `Date` keeps it, for its `tz`.
- `CallbackRule::$callback` is a `\Closure`.

### Errors

The errors of a field, a row and a form are `FormValidationError` objects, never strings. A field of yours that set `$this->errors = ['text']` in `validate()` sets `[new FormValidationError(FormError::CUSTOM, 'text')]`. The class is `final`.

### If you implement the interfaces

- `FieldInterface`: add `isRequired()`, `isDisabled()`, `hasArrayName()`, `getErrors()`; `getPosition()` returns an `int`. A field with a maximum length implements `MaxlengthInterface`.
- `FormRowInterface`: add `withTipOnTop()`, `withStatic()`, `toData()`.
- `FormFieldsetInterface`: add `getPosition()`, `onPrepare()`, `toData()`; `getFormRow()` throws instead of returning null, as `FormInterface::getFieldset()` and `getFormRow()`.
- `setFormRowPosition()` lost its third parameter, which did nothing.

### Unchanged, on purpose

- `DecimalFilter` gives a string (`"1.50"`), so that the decimals asked for are kept.
- A date that does not exist rolls over: `2024-02-30` is stored as `2024-03-01`.
