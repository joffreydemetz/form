<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\Exception\FormException;
use JDZ\Form\Field\Hidden as HiddenField;
use JDZ\Form\Field\Text;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\FormFieldset;
use JDZ\Form\FormRow;
use JDZ\Form\FormRow\Hidden as HiddenRow;
use JDZ\Form\FormValidationError;

class FormRowTest extends TestCase
{
    public function testSetValueDelegatesToField(): void
    {
        $row = new FormRow('name');
        $field = new Text('name');
        $row->setField($field);

        $row->setValue('John');

        $this->assertSame('John', $field->value);
    }

    public function testFilter(): void
    {
        $row = new FormRow('name');
        $field = new Text('name');
        $row->setField($field);

        $data = new FormData(['name' => '  John  ']);
        $row->filter($data);

        $this->assertSame('John', $data->get('name'));
    }

    public function testValidateSuccess(): void
    {
        $row = new FormRow('name');
        $field = new Text('name');
        $row->setField($field);

        $data = new FormData(['name' => 'John']);
        $field->setValue('John');

        $result = $row->validate($data);
        $this->assertTrue($result);
    }

    public function testOnFillValues(): void
    {
        $row = new FormRow('name');
        $field = new Text('name');
        $row->setField($field);

        $data = new FormData(['name' => 'John']);
        $row->onFillValues($data);

        $this->assertSame('John', $field->value);
    }

    public function testToDataIncludesTip(): void
    {
        $row = new FormRow('name');
        $row->setTip('A helpful tip');
        $field = new Text('name');
        $row->setField($field);

        $data = $row->toData();

        $this->assertSame('A helpful tip', $data['tip']);
    }

    public function testBubblesRequiredToField(): void
    {
        $row = new FormRow('name');
        $row->withRequired();
        $field = new Text('name');
        $row->setField($field);

        $data = new FormData(['name' => 'John']);
        $row->filter($data);

        $this->assertTrue($field->required);
    }

    public function testBubblesDisabledToField(): void
    {
        $row = new FormRow('name');
        $row->withDisabled();
        $field = new Text('name');
        $row->setField($field);

        $data = new FormData(['name' => 'John']);
        $row->filter($data);

        $this->assertTrue($field->disabled);
    }

    public function testBubblesPrefixToField(): void
    {
        $row = new FormRow('name');
        $row->setPrefix('form');
        $field = new Text('name');
        $row->setField($field);

        $data = new FormData(['name' => 'John']);
        $row->filter($data);

        $this->assertSame('form', $field->prefix);
    }

    public function testToDataOfARowWithoutField(): void
    {
        $row = new FormRow('name');

        $this->assertSame([
            'renderer' => 'form.field',
            'attrs' => ['class' => 'form-field', 'data-id' => 'name'],
            'name' => 'name',
            'field' => null,
            'prefix' => '',
        ], $row->toData());
    }

    public function testToDataOfAFullyConfiguredRow(): void
    {
        $row = new FormRow('name');
        $row->setField($this->textField('name'))
            ->setLabelText('Name')
            ->withLabel(false)
            ->withOffset()
            ->setPrefix('user')
            ->withArrayName()
            ->withTipOnTop()
            ->withLabelOnTop()
            ->withRequired()
            ->withDisabled()
            ->setTip('Your full name')
            ->setPosition(4);

        $this->assertSame([
            'renderer' => 'form.field',
            'attrs' => [
                'class' => 'form-field tipBefore label-on-top required disabled',
                'data-id' => 'name',
            ],
            'position' => 4,
            'name' => 'name',
            'required' => true,
            'disabled' => true,
            'offsetField' => true,
            'tip' => 'Your full name',
            'field' => [
                'renderer' => 'input',
                'attrs' => [
                    'aria-label' => 'Name',
                    'id' => 'f-name',
                    'name' => 'user[name][]',
                    'required' => 'true',
                    'disabled' => 'true',
                    'type' => 'text',
                    'value' => '',
                    'maxlength' => 250,
                ],
                'name' => 'name',
                'static' => true,
                'staticValue' => '',
            ],
            'prefix' => 'user',
        ], $row->toData());
    }

    public function testToDataIsRepeatable(): void
    {
        // toData() appends to the row's style list on every call: rendering
        // the same row twice must not change (or duplicate) anything.
        $row = new FormRow('name');
        $row->setField($this->textField('name'))
            ->setLabelText('Name')
            ->withStatic()
            ->withReadonly()
            ->withRequired()
            ->withTipOnTop()
            ->withLabelOnTop();

        $first = $row->toData();

        $this->assertSame('form-field static tipBefore label-on-top required readonly', $first['attrs']['class']);
        $this->assertSame($first, $row->toData());
    }

    #[DataProvider('staticRenderings')]
    public function testStaticRendering(bool $static, bool $readonly, ?string $fieldValue, string $class, ?bool $staticFlag, ?string $staticValue): void
    {
        $row = new FormRow('name');
        if (null !== $fieldValue) {
            $field = $this->textField('name');
            $field->setValue($fieldValue);
            $row->setField($field);
        }
        $row->withStatic($static)->withReadonly($readonly);

        $data = $row->toData();

        $this->assertSame($class, $data['attrs']['class']);
        $this->assertSame($staticFlag, $data['static'] ?? null);
        $this->assertSame($staticValue, $data['staticValue'] ?? null);
    }

    public static function staticRenderings(): array
    {
        return [
            'static, not readonly: flag only' => [true, false, 'John', 'form-field static', true, null],
            'static readonly: field value as text' => [true, true, 'John', 'form-field static readonly', true, 'John'],
            'static readonly without field: empty text' => [true, true, null, 'form-field static readonly', true, ''],
            'readonly, not static: no static text' => [false, true, 'John', 'form-field readonly', null, null],
        ];
    }

    #[DataProvider('prepareCases')]
    public function testOnPrepareMakesDisabledRowsStatic(bool $rowDisabled, bool $fieldDisabled, bool $static): void
    {
        $field = $this->textField('name');
        $field->withDisabled($fieldDisabled);
        $row = new FormRow('name');
        $row->setField($field)->withDisabled($rowDisabled);

        $this->assertTrue($row->onPrepare());
        $this->assertSame($static, $row->toData()['static'] ?? false);
    }

    public static function prepareCases(): array
    {
        return [
            'enabled row and field' => [false, false, false],
            'disabled row' => [true, false, true],
            'disabled field' => [false, true, true],
        ];
    }

    public function testDisabledReadonlyRowRendersItsFilledValueAsStaticTextAfterPrepare(): void
    {
        $row = new FormRow('name');
        $row->setField($this->textField('name'))->withDisabled()->withReadonly();

        $row->onFillValues(new FormData(['name' => 'John']));
        $row->onPrepare();
        $data = $row->toData();

        $this->assertSame('form-field static disabled readonly', $data['attrs']['class']);
        $this->assertTrue($data['static']);
        $this->assertSame('John', $data['staticValue']);
    }

    #[DataProvider('labelModes')]
    public function testLabelOffsetAndAriaLabel(bool $label, string $labelText, bool $offset, ?string $renderedLabel, ?bool $offsetField, ?string $ariaLabel): void
    {
        $row = new FormRow('name');
        $row->setField($this->textField('name'))
            ->setLabelText($labelText)
            ->withLabel($label)
            ->withOffset($offset);

        $data = $row->toData();

        $this->assertSame($renderedLabel, $data['label'] ?? null);
        $this->assertSame($offsetField, $data['offsetField'] ?? null);
        $this->assertSame($ariaLabel, $data['field']['attrs']['aria-label'] ?? null);
    }

    public static function labelModes(): array
    {
        return [
            'visible label' => [true, 'Name', false, 'Name', null, null],
            'visible label wins over offset' => [true, 'Name', true, 'Name', null, null],
            'no label text, offset' => [true, '', true, null, true, null],
            'no label text, no offset' => [true, '', false, null, null, null],
            'hidden label becomes aria-label' => [false, 'Name', false, null, null, 'Name'],
            'hidden label with offset' => [false, 'Name', true, null, true, 'Name'],
            'hidden label without text' => [false, '', false, null, null, null],
        ];
    }

    #[DataProvider('fieldNames')]
    public function testPrefixAndArrayNameShapeTheFieldName(string $prefix, bool $arrayName, string $fieldName): void
    {
        $row = new FormRow('tags');
        $row->setField($this->textField('tags'))
            ->setPrefix($prefix)
            ->withArrayName($arrayName);

        $data = $row->toData();

        $this->assertSame($prefix, $data['prefix']);
        $this->assertSame($fieldName, $data['field']['attrs']['name']);
    }

    public static function fieldNames(): array
    {
        return [
            'plain' => ['', false, 'tags'],
            'array' => ['', true, 'tags[]'],
            'prefixed' => ['form', false, 'form[tags]'],
            'prefixed array' => ['form', true, 'form[tags][]'],
        ];
    }

    #[DataProvider('rowFlags')]
    public function testRowFlagIsRenderedAndBubbledToTheField(string $method, string $class, string $key): void
    {
        $row = new FormRow('name');
        $row->setField($this->textField('name'));
        $row->{$method}();

        $data = $row->toData();

        $this->assertSame($class, $data['attrs']['class']);
        $this->assertTrue($data[$key]);
        $this->assertSame('true', $data['field']['attrs'][$key]);
    }

    public static function rowFlags(): array
    {
        return [
            'required' => ['withRequired', 'form-field required', 'required'],
            'disabled' => ['withDisabled', 'form-field disabled', 'disabled'],
            'readonly' => ['withReadonly', 'form-field readonly', 'readonly'],
        ];
    }

    public function testRowFlagsLeftOffDoNotResetTheFieldOwnFlags(): void
    {
        $field = $this->textField('name');
        $field->withRequired()->withDisabled()->withReadonly()->withArrayName()->setPrefix('own');
        $row = new FormRow('name');
        $row->setField($field);

        $attrs = $row->toData()['field']['attrs'];

        $this->assertSame('own[name][]', $attrs['name']);
        $this->assertSame('true', $attrs['required']);
        $this->assertSame('true', $attrs['disabled']);
        $this->assertSame('true', $attrs['readonly']);
    }

    public function testHiddenRowNeverRendersItsLabelButKeepsItAsAriaLabel(): void
    {
        $field = new HiddenField('token');
        $field->uid = 'f-token';
        $row = new HiddenRow('token');
        $row->setField($field)->setLabelText('Token');

        $this->assertSame([
            'renderer' => 'form.hidden',
            'attrs' => ['class' => 'form-field', 'data-id' => 'token'],
            'name' => 'token',
            'field' => [
                'renderer' => 'input',
                'attrs' => [
                    'aria-label' => 'Token',
                    'id' => 'f-token',
                    'name' => 'token',
                    'type' => 'hidden',
                    'value' => '',
                ],
                'name' => 'token',
                'hidden' => true,
            ],
            'prefix' => '',
        ], $row->toData());
    }

    #[DataProvider('requiredErrors')]
    public function testValidateFailurePrefixesFieldErrorsWithTheLabel(string $labelText, string $message): void
    {
        $row = new FormRow('name');
        $row->setLabelText($labelText)->withRequired()->setField(new Text('name'));
        $data = new FormData(['name' => '']);
        $row->onFillValues($data);

        $this->assertFalse($row->validate($data));

        $errors = $row->getErrors();
        $this->assertCount(1, $errors);
        $this->assertInstanceOf(FormValidationError::class, $errors[0]);
        $this->assertSame(FormError::REQUIRED, $errors[0]->code);
        $this->assertSame($message, $errors[0]->message);
    }

    public static function requiredErrors(): array
    {
        return [
            'with label' => ['Name', '<strong>Name</strong>: This field is required'],
            'without label' => ['', 'This field is required'],
        ];
    }

    public function testValidateFailurePrefixesLegacyStringErrorsWithTheLabel(): void
    {
        $field = new class ('name') extends Text {
            public function validate(FormData $data): bool
            {
                $this->errors = ['Bad value'];
                return false;
            }
        };
        $row = new FormRow('name');
        $row->setLabelText('Name')->setField($field);

        $this->assertFalse($row->validate(new FormData(['name' => 'x'])));
        $this->assertSame(['<strong>Name</strong>: Bad value'], $row->getErrors());
    }

    public function testDisabledRowSkipsValidationAndDropsTheSubmittedValue(): void
    {
        $row = new FormRow('name');
        $row->withRequired()->withDisabled()->setField(new Text('name'));
        $data = new FormData(['name' => '']);
        $row->onFillValues($data);

        $this->assertTrue($row->validate($data));
        $this->assertSame([], $row->getErrors());
        $this->assertFalse($data->has('name'));
    }

    public function testRowWithoutFieldIsANoOpThroughTheLifecycle(): void
    {
        $row = new FormRow('name');
        $row->withRequired()->setValue('ignored');
        $data = new FormData(['name' => ' <b>x</b> ']);

        $row->onFillValues($data);
        $row->filter($data);

        $this->assertTrue($row->validate($data));
        $this->assertSame([], $row->getErrors());
        $this->assertSame(['name' => ' <b>x</b> '], $data->all());
    }

    #[DataProvider('relativeMoves')]
    public function testRelativePositionHelpersMoveTheRowTowardTheStart(string $moved, string $method, string $offset, array $positions): void
    {
        $rows = $this->fieldsetRows('a', 'b', 'c', 'd');

        $rows[$moved]->{$method}($offset);

        $this->assertSame($positions, $this->positions($rows));
    }

    public static function relativeMoves(): array
    {
        return [
            'before the previous row' => ['d', 'setFormRowPositionBefore', 'c', ['a' => 1, 'b' => 2, 'd' => 3, 'c' => 4]],
            'before the first row' => ['d', 'setFormRowPositionBefore', 'a', ['d' => 1, 'a' => 2, 'b' => 3, 'c' => 4]],
            'before a middle row' => ['d', 'setFormRowPositionBefore', 'b', ['a' => 1, 'd' => 2, 'b' => 3, 'c' => 4]],
            'after the first row' => ['c', 'setFormRowPositionAfter', 'a', ['a' => 1, 'c' => 2, 'b' => 3, 'd' => 4]],
            'after a middle row' => ['d', 'setFormRowPositionAfter', 'b', ['a' => 1, 'b' => 2, 'd' => 3, 'c' => 4]],
        ];
    }

    #[DataProvider('absoluteMoves')]
    public function testSetFormRowPosition(string $moved, int|string $position, string $direction, array $positions): void
    {
        $rows = $this->fieldsetRows('a', 'b', 'c', 'd');

        $rows[$moved]->setFormRowPosition($position, $direction);

        $this->assertSame($positions, $this->positions($rows));
    }

    public static function absoluteMoves(): array
    {
        return [
            'last overrides the direction' => ['a', 'last', 'before', ['b' => 1, 'c' => 2, 'd' => 3, 'a' => 4]],
            'first overrides the direction' => ['d', 'first', 'after', ['d' => 1, 'a' => 2, 'b' => 3, 'c' => 4]],
            'number, before, moving down' => ['a', 3, 'before', ['b' => 1, 'c' => 2, 'a' => 3, 'd' => 4]],
            'number, before, moving up' => ['d', 2, 'before', ['a' => 1, 'd' => 2, 'b' => 3, 'c' => 4]],
            'number, after, moving down' => ['a', 2, 'after', ['b' => 1, 'a' => 2, 'c' => 3, 'd' => 4]],
            'numeric string is cast' => ['d', '2', 'after', ['a' => 1, 'd' => 2, 'b' => 3, 'c' => 4]],
        ];
    }

    public function testRelativePositionHelpersAreNoOpsOutsideAFieldset(): void
    {
        $row = new FormRow('x');
        $row->setPosition(5);

        $row->setFormRowPositionAfter('y')->setFormRowPositionBefore('y');

        $this->assertSame(5, $row->getPosition());
    }

    #[DataProvider('relativeHelpers')]
    public function testPositioningRelativeToAnUnknownRowThrows(string $method): void
    {
        $rows = $this->fieldsetRows('a', 'b');

        $this->expectException(FormException::class);
        $this->expectExceptionMessage('Field main.zzz not found in Fieldset main');

        $rows['a']->{$method}('zzz');
    }

    public static function relativeHelpers(): array
    {
        return [
            'after' => ['setFormRowPositionAfter'],
            'before' => ['setFormRowPositionBefore'],
        ];
    }

    private function textField(string $name): Text
    {
        $field = new Text($name);
        $field->uid = 'f-' . $name;
        return $field;
    }

    /**
     * @return array<string, FormRow>
     */
    private function fieldsetRows(string ...$names): array
    {
        $fieldset = new FormFieldset('main');
        $rows = [];
        foreach ($names as $name) {
            $rows[$name] = new FormRow($name);
            $fieldset->addFormRow($rows[$name]);
        }
        return $rows;
    }

    /**
     * @param array<string, FormRow> $rows
     * @return array<string, int> row name => position, ordered by position
     */
    private function positions(array $rows): array
    {
        $positions = array_map(static fn(FormRow $row): int => $row->getPosition(), $rows);
        asort($positions);
        return $positions;
    }

    public function testEachValidationReportsOnlyItsOwnErrors(): void
    {
        $row = new FormRow('name');
        $row->withRequired()->setField(new Text('name'));

        $empty = new FormData(['name' => '']);
        $row->onFillValues($empty);
        $this->assertFalse($row->validate($empty));
        $this->assertFalse($row->validate($empty));
        $this->assertCount(1, $row->getErrors());

        $filled = new FormData(['name' => 'Ada']);
        $row->onFillValues($filled);
        $this->assertTrue($row->validate($filled));
        $this->assertSame([], $row->getErrors());
    }

    public function testSetFormRowPositionOutsideAFieldsetIsANoOp(): void
    {
        $row = new FormRow('name');

        $this->assertSame($row, $row->setFormRowPosition('first'));
    }

    public function testARowMovesAfterALaterRow(): void
    {
        $fieldset = new FormFieldset('main');
        foreach (['a', 'b', 'c'] as $name) {
            $fieldset->addFormRow(new FormRow($name));
        }

        $fieldset->getFormRow('a')->setFormRowPositionAfter('c');

        $this->assertSame(['b', 'c', 'a'], array_keys($fieldset->toData()['fields']));
    }
}
