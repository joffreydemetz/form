# JDZ Form

A framework-agnostic PHP library for building, filtering and validating forms.

## Features

- 🧱 **Rich field set**: text, email, url, tel, password, search, number, date/datetime/time/month/week/year, color, file, image (media-library picker), hidden, checkbox, radio, select, textarea
- 🧹 **Filters**: normalize input before validation (string, int, decimal, bool, array, email, url, tel, date, time, color, or a custom callback)
- ✅ **Rules**: declarative validation with typed error handling
- 🗂️ **Structure**: group fields into fieldsets and form rows (including boolean, checkboxes, input-group and hidden rows)
- 🔒 **CSRF & captcha**: opt-in per form
- 🔗 **Fluent API**: chainable configuration, framework-agnostic rendering via `toData()`
- ✅ **Tested** on PHP 8.5 and 8.6

## Installation

```bash
composer require jdz/form
```

## Requirements

- PHP 8.5 or later, tested on 8.5 and 8.6; on PHP 8.2 to 8.4, use `^1.3`
- `ext-dom`, `ext-libxml`, `ext-mbstring`

## Quick start

A form is a subclass of `Form` that builds its rows in `populate()`:

```php
use JDZ\Form\Field\Email;
use JDZ\Form\Field\Text;
use JDZ\Form\Field\Textarea;
use JDZ\Form\Form;
use JDZ\Form\FormButton;
use JDZ\Form\FormData;

final class ContactForm extends Form
{
    protected function populate(): void
    {
        $this->makeFormFieldset('main')->setLabel('Contact');

        $name = $this->makeFormRow('name', 'main');
        $name->setLabelText('Name')->withRequired();
        $name->setField((new Text('name'))->setMaxlength(100));

        $email = $this->makeFormRow('email', 'main');
        $email->setLabelText('Email')->withRequired();
        $email->setField(new Email('email'));

        $message = $this->makeFormRow('message', 'main');
        $message->setLabelText('Message');
        $message->setField((new Textarea('message'))->setMaxlength(2000));

        $this->addButton((new FormButton('send'))->setText('Send'));
    }
}

$form = new ContactForm('contact');
$form->setAction('/contact')->withCsrf();
$form->init(new FormData($_POST));

if ($form->submit()) {
    $data = $form->getData();   // filtered: '  Ada ' is 'Ada', 'Ada@Example.COM' is 'ada@example.com'
} else {
    $errors = $form->getErrors();
}

$view = $form->toData();        // hand it to your templates
```

The [examples](examples/) build forms row by row from outside the class, and cover the
other field types, bot protection, comparison rules and callbacks.

## Lifecycle

- `init(FormData $data)` runs `populate()` (which creates the `main` fieldset), then
  `onAfterPopulate()`, fills every field from the data (a field missing from the data takes
  its default), and prepares the rows: an empty fieldset is dropped. Override
  `onBeforeInit()` and `onAfterPopulate()` to hook in.
- `submit()` runs `filter()` then `validate()`, and is `true` when no field has an error.
  `filter()` writes the cleaned values back into the `FormData`, so `getData()` holds the
  values to store. A disabled field is removed from the data and never validated.
- `getErrors()` lists `FormValidationError` objects: `code` is a `FormError` case
  (`REQUIRED`, `INVALID_EMAIL`, `TOO_MANY_CHARS`…), `message` the text, prefixed by the row
  label in `<strong>` (the message holds HTML), and the object is `Stringable`.

## Fields

Each field class lives in `JDZ\Form\Field`. With no filter set by hand, `filter()` gives a
field the `StringFilter` plus its own filter; its own rule is added on `validate()`.

| Field | Own filter | Own rule |
|---|---|---|
| `Text`, `Search`, `Hidden`, `File`, `Textarea` | — | a value longer than `maxlength` is cut |
| `Password` | — | with `setPw()`, the `PasswordRule` checks the policy (length, upper, lower, digit, special); a too-long password is rejected, never cut |
| `Email` | lowercased, characters outside an address dropped | `EmailRule` |
| `Url` | a bare domain gets `http://`; a `/path`, `?query` or `#anchor` stays | `UrlRule`: http(s) with a host, or a link inside the site |
| `Tel` | keeps `0-9 + . - ( )` | `TelRule` |
| `Number` | `IntFilter`, or `DecimalFilter` with `withDecimal()`; empty is `null` | `min` / `max` clamp the value |
| `Date`, `Datetime`, `Month`, `Week`, `Year` | stored as `Y-m-d`, `Y-m-d H:i:s` for a datetime, `Y` for a year (a month as its first day, a week as its Monday) | `DateRule` on the stored format |
| `Time` | `HH:MM`; empty or out of range is `null` | `TimeRule` |
| `Color` | `#RRGGBB` (`#abc` is expanded); empty stays empty | `ColorRule` |
| `Checkbox`, `Radio`, `Select` | — | — |
| `Image` | — | — (a path picked from a media library) |

`withRequired()` (on the row or the field) adds the `RequiredRule`. Other rules, added with
`$field->addRule()`: `PatternRule` (`setPattern()`), `EqualsRule`, `GtRule`, `LtRule`,
`DateGtRule`, `DateLtRule` (each `setCompareTo('<other field>')`), `BotRule` (a honeypot:
fails when the field is filled), `CallbackRule` (`setCallback()`). Filters, added with
`$field->addFilter()`: `StringFilter`, `IntFilter`, `DecimalFilter`, `BoolFilter`,
`ArrayFilter`, `CallbackFilter`, and the field filters above. A field that has filters set
by hand runs those only. Two rules of one kind on a field need two names (`setName()`).

The properties of a field, an option, a filter or a rule are readable (`$field->type`,
`$field->rules`) and written through their setters only.

### Lists

A field holds one value. It holds a list when it is posted as one (`withArrayName()`, on the
row or the field), when it is a multiple `Select` or when it has an `ArrayFilter`; its rules
then check each member. A list posted for any other field (`email[]=x`) is read as an empty
value, so a `string` you expect in the data is never an array.

## Rows and fieldsets

A row (`FormRow`) carries the label, tip, required / disabled / readonly flags and one field;
fieldsets (`FormFieldset`) group rows and keep them ordered (`setFormRowPosition()`,
`setFormRowPositionAfter()`, `setFormRowPositionBefore()`). Other rows in
`JDZ\Form\FormRow`:

- `Hidden`: a hidden input, kept outside the fieldsets;
- `Boolean`: a yes / no radio pair (`setYesText()`, `setNoText()`);
- `Checkboxes`: a list of `Checkbox` items, in columns, with an optional maximum selection;
- `Inputgroup`: several parts on one line, fields, `JDZ\Renderer\Span` texts and
  `FormButton`s (`addPart()`); its field parts are filled, filtered and validated.

## Rendering

The package renders nothing: `toData()` returns arrays for your templates. Each array has a
`renderer` (the template to use: `form`, `form.fieldset`, `form.field`, `form.hidden`,
`checkboxes`, `inputgroup`, `input`, `textarea`, `select`) and `attrs`:

- the form: `name`, `prefix`, `csrf`, `captcha`, `fieldsets`, `fields` (the hidden rows),
  `buttons`;
- a fieldset: `name`, `label`, `description`, `fields`;
- a row: `name`, `label`, `tip`, `required`, `prefix`, `field`, and `static` /
  `staticValue` for a row shown as text;
- a field: `name`, `value`; `content` for a textarea, `options` / `selected` for a select.

**Every value in `toData()` is raw** — value, textarea content, placeholder, pattern:
the renderer escapes each once. Note that the `StringFilter` every field runs stores
`&`, `<` and `>` as `&amp;`, `&lt;`, `&gt;`, so a renderer that escapes stored values
should not double-encode existing entities (`htmlspecialchars(..., double_encode: false)`).

## Changelog and upgrade

See [CHANGELOG.md](CHANGELOG.md), and [UPGRADE.md](UPGRADE.md) to move from 1.x to 2.0.0.

## Testing

```bash
composer test
```

## License

MIT — see [LICENSE](LICENSE).
