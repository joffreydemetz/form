# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.3`: 1.3.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.3` branch.

### Requirements

- PHP 8.5 or later.
- PHPUnit 13 for the package's own tests.

### Types

Every file already declares `strict_types=1`. The untyped parameters get a type:

- `setValue(mixed $value)` on `FieldInterface`, `Field`, `FormRow`, `SelectField` and the fields that override it (`Color`, `Number`, `Time`);
- `Field::setDefault(string $default)`: the property is a `string` already, so another type was a `TypeError`;
- `clean(mixed $value): mixed` on `Filter` and every filter;
- `SelectField::addOption()` takes a `SelectFieldOption` or a `SelectFieldOptgroup`.

A subclass that overrides one of these methods must declare the same parameter type.

### Changed

- `FieldInterface` gains accessors for what the package read as public properties through the interface: `isRequired()`, `isDisabled()`, `getErrors()`, and `getMaxlength()` on the fields that have a `maxlength` (inputs and textareas). The package reads them through the accessors; a class of yours that implements `FieldInterface` must add them.
