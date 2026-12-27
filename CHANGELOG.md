# Changelog

## 2.0.0 — 2026-12-28

Requires PHP 8.5 (tested on 8.5 and 8.6), `jdz/data ^3.0` and `jdz/htmlrenderer ^2.0`. Read [UPGRADE.md](UPGRADE.md) before moving from 1.x.

- A list posted for a single value (`email[]=x`) is an empty value. It was a `TypeError`, so an error page any visitor could cause, on `Email`, `Tel`, `Password`, `Color` and the date fields; the other fields handed the array to your code. A list never holds another list.
- A field posted as a list has each of its values checked by `EmailRule`, `UrlRule` and `PatternRule` (`DateRule`, `TelRule`…): it was a `TypeError`, or always refused for a URL.
- `Date` and `Color` fields read a number as its text and any other type as no value: a `Year` filled from an integer column was a `TypeError`.
- A text with an `ArrayFilter` shown again after a submit holds its values, comma-separated (it showed "Array").
- `DateGtRule` / `DateLtRule`: a control value that is a list or a boolean is no control date (it was a `TypeError`).
- Rows named by a number keep their order when they are moved.
- The public properties of the fields, options, filters, rules and errors are read-only from outside. New setters where a property was the only way: `Field::setUid()`, `Time::setMin()` / `setMax()`, `Rule::setName()`; `Rule::setErrorCode()` takes null.
- `FieldInterface` has `isRequired()`, `isDisabled()`, `hasArrayName()` and `getErrors()`; `MaxlengthInterface` (inputs and textareas) has `getMaxlength()`. The row and fieldset interfaces declare what the form calls on them, and `getFieldset()` / `getFormRow()` are no longer nullable: they throw.
- `setValue()` and `clean()` take `mixed`, `setDefault()` a `string`, `addOption()` an option or an optgroup.
- Removed: the `$config` parameter of the fields' constructor (a `Date` keeps its own), the unused `$direction` parameter of `setFormRowPosition()`, and errors given as plain strings.
- `FormValidationError` is a `final readonly` class.
- PHPUnit 13.

## 1.3.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- `Inputgroup`: a part added without a uid and without a name (a `Span`, a nameless button) is keyed `part-<object id>`; `spl_object_hash()` is deprecated in PHP 8.6. The keys are internal: `getParts()` returns a list.
- Trimming strips a form feed (`\f`) on every PHP version, as PHP 8.6's `trim()` does by default: the filters (`Filter`, `EmailFilter`, `DateFilter`, `TimeFilter`) and an empty `Number`. A value with a leading or trailing form feed is stored without it on PHP 8.2 to 8.5 too.
- `Filter` and its subclasses: a number or a boolean put in the data by code is kept as it is (it was a `TypeError`); only strings are trimmed.
- `MaxlengthRule`: an `arrayName` input cuts each of its values to the `maxlength` (it was a `TypeError`).
- `UrlFilter`: a value `parse_url()` cannot read (`http:///x`) is kept as typed, and `UrlRule` rejects it (it was a `TypeError`, a 500 on submit).
- `DateGtRule` / `DateLtRule`: a control field missing from the data is no control date, so the rule passes (Carbon read it as now: the field was compared with the current time).
- A number in the data (a `TINYINT` read as an int) is read as its string by `Checkboxes` and `Boolean` rows and by a multiple `Select` (it was a `TypeError`): a stored `0` checks No.
- `SelectFieldOptgroup`: a clone has its own options, so a cloned select no longer shares the options of its optgroups with the original.
- `EmailFilter`: the accent and ligature patterns read `[A-Za-z]` (`[A-za-z]` also took `[ \ ] ^ _` and the backtick); no change on real input.
- `DecimalFilter`: a negative `decimals` means no decimal, the PHP 8.2 result (`number_format()` rounds left of the point since PHP 8.3).
- `FormFieldsetInterface` declares `setFormRowPositionAfter()` / `setFormRowPositionBefore()`, and `FormRowInterface` declares `setValue()`: the classes had them and callers used them through the interfaces. A class of yours that implements these interfaces must add them.
- composer.json: `ext-dom`, `ext-libxml` and `ext-mbstring` required (they were used). `jdz/htmlrenderer ^1.0.4`: older releases lack `Element` or the `addAriaAttr(): static` signature, so `^1.0` never installed a working set. `nesbot/carbon ^3.15.2`, the release that fixes its advisories: Composer refuses every Carbon 2 release and the 3.x ones before it anyway. PHPUnit fails on a deprecation.
- The examples run again (`addFormRow()`, `getErrors()`).
- Docblocks on every class and public method. README: the lifecycle, the field types with their filters and rules, the rows, the `toData()` arrays; the changelog moved to this file.

## 1.2.0 — 2026-10-11

Changes what forms accept and store: check one edit form per field type after the update.

- **Every field's own filter runs.** The filters all shared the name `raw`, so only the `StringFilter` ever ran, and `filter()` never attached a field's own filters unless `init()` was called. Now, with no filter set by hand, a field gets its own on `filter()`: emails are lowercased, phones keep `0-9 + . - ( )` only, a bare domain gets `http://` (a `/path`, `?query` or `#anchor` stays as typed), colours become `#RRGGBB` (empty stays empty), numbers are cast (an empty one is `null`), dates are stored in their storage format (a month as its first day, a week as its Monday, a datetime-local as `Y-m-d H:i:s`).
- **Raw values**: `toData()` hands values over raw and `InputField` no longer escapes its value; the renderer escapes each once.
- **Empty is not a value**: an empty `Number` is `null` (a required one fails; `0` is a value; `min` / `max` no longer turn an empty number into a bound). An empty or unreadable `Time` is `null` (it used to be `00:00`) and `9:30` reads as `09:30`; an out-of-range time is no time (it was clamped to another one). Time columns must be nullable.
- **New validation**: `Url` (an http(s) URL with a host, or a link inside the site) and `Time` check their format; date fields check their stored format, anchored (a `Week` used to fail on valid data, `2024-06-15xyz` used to pass); a textarea is cut to its `maxlength` server side.
- **Inputgroup** fills, filters and validates its field parts (defaults, filters, rules, the row's required flag); a required part left empty now fails on the server.
- **Fieldsets** honour their position (positioned first, then the others in order), and each is built once.
- **`Form::toData()`** carries `prefix`, `csrf` and `captcha`.
- `FormRow::onPrepare()` keeps a row made static with `withStatic()`.
- **A clone is an independent deep copy** (filters, rules, select options); it used to reset placeholder, pattern, value, options.
- `CallbackFilter` instances are named one per instance, so several can sit on one field.
- `StringFilter` no longer dies on a second `<script>` block nor warns on a bare `&`.

## 1.1.3 — 2026-10-10

- Fields: a `null` value is empty (a required field fails, no `TypeError`); `StringFilter` cleans a missing value and keeps `"0"`; `setPosition()` accepts a numeric string; `setRules()` keys the rules by name; `isStaticEmpty()` was inverted.
- Validation (form, row, field, checkboxes) starts without the previous errors; the maxlength rule is added once.
- Row positions: moves work in both directions and rows are renumbered, so none share a position or vanish from `toData()`; a partial `setFormRowPositions()` keeps the other rows; `setFormRowPosition()` outside a fieldset does nothing.
- `Form`: `getValue()` reads the field; a duplicate hidden row returns the stored one; a refused hidden row no longer drops a visible row of the same name.
- Checkboxes: `"0"` is a checked value (a required `Boolean` accepts No), values match exactly, `withArrayName()` reaches the items added before it.
- Select: `"0"` is a value, options match exactly (`1` is not `01`), an immutable select keeps its selection; `hasOptions()` counts a lone option or optgroup, `areDisabled()` reaches grouped options.
- Dates: `Month` and `Week` accept what the browser posts (`2024-06`, `2024-W24`), weeks render in the ISO year; an unparsable date is a validation error or no value, never a Carbon exception.
- `Tel` accepts international numbers and brackets; `ColorFilter` expands `#ABC` to `#AABBCC`; `MaxlengthRule` counts characters, not bytes.
- `Password`: a too-long password is rejected, no longer cut; without `setPw()` it adds no empty-pattern rule. `PatternRule` without a pattern is a `LogicException`.
- `ArrayFilter` no longer recurses forever.

## 1.1.2 — 2026-08-23

- `Image`: no length cap on a path written by the media library.

## 1.1.0 — 2026-08-23

- `Image` field: the media library picker.
- `toStatic()`: a disabled field with no value is no longer fatal.

## 1.0.5 — 2026-08-19

- Fields get an `id` attribute from a lazy uid, so labels can carry `for`.

## 1.0.4 — 2026-08-17

- `Boolean`: the yes / no list is built on demand, its radios have distinct uids; a `'0'` value is rendered.

## 1.0.3 — 2026-07-08

- `InputField` casts its value for strict types.

## 1.0.2 — 2026-07-08

- The `toData()` contract.

## 1.0.1 — 2026-07-06

- `Inputgroup` and `Boolean` rows; the interfaces in `JDZ\Form\Contract`; tests.

## 1.0.0 — 2026-02-11

- First release, from Callisto.
