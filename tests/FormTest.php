<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\Form;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\FormFieldset;
use JDZ\Form\FormRow;
use JDZ\Form\FormButton;
use JDZ\Form\FormValidationError;
use JDZ\Form\Field\Text;
use JDZ\Form\Field\Email;
use JDZ\Form\Field\Hidden;
use JDZ\Form\FormRow\Hidden as HiddenRow;
use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Contract\FormInterface;
use JDZ\Form\Exception\FormException;
use JDZ\Form\Exception\RuleException;
use JDZ\Form\Rule\CallbackRule;

class FormTest extends TestCase
{
    private function createForm(string $name = 'test_form'): Form
    {
        return new Form($name);
    }

    private function textRow(string $name, string $label = ''): FormRow
    {
        $row = new FormRow($name);
        $row->setLabelText($label);
        $row->setField(new Text($name));
        return $row;
    }

    private function hiddenRow(string $name): HiddenRow
    {
        $row = new HiddenRow($name);
        $row->setField(new Hidden($name));
        return $row;
    }

    /**
     * Form "contact": fieldset main (name), fieldset extra (city), hidden row id.
     */
    private function createPopulatedForm(): Form
    {
        $form = $this->createForm('contact');
        $form->makeFormFieldset('main');
        $form->makeFormFieldset('extra');
        $form->addFormRow($this->textRow('name', 'Name'));
        $form->addFormRow($this->textRow('city', 'City'), 'extra');
        $form->addFormRow($this->hiddenRow('id'));
        return $form;
    }

    private function refusingRow(string $name): FormRow
    {
        return new class ($name) extends FormRow {
            public function onPrepare(): bool
            {
                return false;
            }
        };
    }

    private function refusingHiddenRow(string $name): HiddenRow
    {
        return new class ($name) extends HiddenRow {
            public function onPrepare(): bool
            {
                return false;
            }
        };
    }

    /**
     * @return list<array{FormError, string}>
     */
    private function errorSummary(Form $form): array
    {
        return array_map(
            static fn(FormValidationError $error): array => [$error->code, $error->message],
            $form->getErrors(),
        );
    }

    // ---- toData ----

    public static function formAttrsProvider(): iterable
    {
        $base = ['data-id' => 'contact', 'action' => '', 'method' => 'POST', 'name' => 'contact'];

        yield 'defaults: vertical POST form' => [
            static fn(Form $form) => null,
            ['class' => 'vertical'] + $base,
        ];
        yield 'horizontal form has no class' => [
            static fn(Form $form) => $form->withVertical(false),
            $base,
        ];
        yield 'wide comes after vertical' => [
            static fn(Form $form) => $form->withWide(),
            ['class' => 'vertical wide'] + $base,
        ];
        yield 'wide horizontal form' => [
            static fn(Form $form) => $form->withVertical(false)->withWide(),
            ['class' => 'wide'] + $base,
        ];
        yield 'layout classes precede custom styles' => [
            static fn(Form $form) => $form->withWide()->addStyle('compact'),
            ['class' => 'vertical wide compact'] + $base,
        ];
        yield 'GET form with an action' => [
            static fn(Form $form) => $form->setAction('/search')->setMethod(FormInterface::METHOD_GET),
            ['class' => 'vertical', 'data-id' => 'contact', 'action' => '/search', 'method' => 'GET', 'name' => 'contact'],
        ];
        yield 'multipart form declares its enctype' => [
            static fn(Form $form) => $form->withMultipart(),
            ['class' => 'vertical'] + $base + ['enctype' => 'multipart/form-data'],
        ];
    }

    #[DataProvider('formAttrsProvider')]
    public function testToDataRendersFormAttributes(Closure $configure, array $expectedAttrs): void
    {
        $form = $this->createForm('contact');
        $configure($form);

        // D22-3 (1.2.0): prefix, csrf and captcha are part of the form data
        $this->assertSame(
            ['renderer' => 'form', 'attrs' => $expectedAttrs, 'name' => 'contact', 'prefix' => '', 'csrf' => false, 'captcha' => false],
            $form->toData(),
        );
    }

    public function testToDataIsStableAcrossCalls(): void
    {
        $form = $this->createForm('contact');
        $form->withWide();

        $first = $form->toData();
        $second = $form->toData();

        $this->assertSame($first, $second);
        $this->assertSame('vertical wide', $second['attrs']['class']);
    }

    public function testToDataRendersFieldsetsHiddenRowsAndButtons(): void
    {
        $form = $this->createForm('contact');
        $form->makeFormFieldset('main')->setLabel('Main');
        $form->makeFormFieldset('extra');
        $form->makeFormRow('name');
        $form->makeFormRow('city', 'extra');
        $form->addFormRow(new HiddenRow('id'));
        $form->addButton((new FormButton('send'))->setText('Send'));
        $form->addButton((new FormButton('cancel'))->setText('Cancel'));

        $data = $form->toData();

        $this->assertSame([
            'main' => [
                'renderer' => 'form.fieldset',
                'attrs' => ['class' => 'form-fieldset', 'data-name' => 'main'],
                'name' => 'main',
                'label' => 'Main',
                'fields' => [
                    'name' => [
                        'renderer' => 'form.field',
                        'attrs' => ['class' => 'form-field', 'data-id' => 'name'],
                        'position' => 1,
                        'name' => 'name',
                        'field' => null,
                        'prefix' => '',
                    ],
                ],
            ],
            'extra' => [
                'renderer' => 'form.fieldset',
                'attrs' => ['class' => 'form-fieldset', 'data-name' => 'extra'],
                'name' => 'extra',
                'fields' => [
                    'city' => [
                        'renderer' => 'form.field',
                        'attrs' => ['class' => 'form-field', 'data-id' => 'city'],
                        'position' => 1,
                        'name' => 'city',
                        'field' => null,
                        'prefix' => '',
                    ],
                ],
            ],
        ], $data['fieldsets']);

        $this->assertSame([
            'id' => [
                'renderer' => 'form.hidden',
                'attrs' => ['class' => 'form-field', 'data-id' => 'id'],
                'name' => 'id',
                'field' => null,
                'prefix' => '',
            ],
        ], $data['fields']);

        $this->assertSame(['send', 'cancel'], array_keys($data['buttons']));
        $this->assertSame('Send', $data['buttons']['send']['text']);
        $this->assertSame('Cancel', $data['buttons']['cancel']['text']);
    }

    public function testToDataRendersFieldsetsInTheirCurrentOrder(): void
    {
        $form = $this->createForm('contact');
        foreach (['extra', 'captcha', 'main'] as $name) {
            $form->makeFormFieldset($name);
            $form->makeFormRow($name . '_row', $name);
        }

        $form->setFieldsetsOrder(['extra']);

        $this->assertSame(['main', 'extra', 'captcha'], array_keys($form->toData()['fieldsets']));
    }

    // ---- fieldsets ----

    public static function fieldsetsOrderProvider(): iterable
    {
        yield 'main first, captcha after the listed fieldsets' => [
            ['captcha', 'b', 'a', 'main'], ['b', 'a'], ['main', 'b', 'a', 'captcha'],
        ];
        yield 'main is forced first even when listed later' => [
            ['a', 'b', 'main'], ['b', 'main', 'a'], ['main', 'b', 'a'],
        ];
        yield 'unlisted fieldsets keep their relative order at the end' => [
            ['x', 'y', 'z', 'main'], ['z'], ['main', 'z', 'x', 'y'],
        ];
        yield 'unknown names are ignored' => [
            ['a', 'b'], ['ghost', 'b'], ['b', 'a'],
        ];
    }

    #[DataProvider('fieldsetsOrderProvider')]
    public function testSetFieldsetsOrder(array $existing, array $order, array $expected): void
    {
        $form = $this->createForm();
        foreach ($existing as $name) {
            $form->addFieldset(new FormFieldset($name));
        }

        $form->setFieldsetsOrder($order);

        $this->assertSame($expected, array_keys($form->getFieldsets()));
    }

    public function testMakeFormFieldsetReturnsTheExistingFieldset(): void
    {
        $form = $this->createForm();
        $fieldset = $form->makeFormFieldset('details');

        $this->assertSame('details', $fieldset->getName());
        $this->assertSame($fieldset, $form->makeFormFieldset('details'));
        $this->assertSame(['details'], array_keys($form->getFieldsets()));
    }

    public function testAddFieldsetKeepsTheFirstFieldsetOfAName(): void
    {
        $form = $this->createForm();
        $first = new FormFieldset('details');
        $form->addFieldset($first);

        $returned = $form->addFieldset(new FormFieldset('details'));

        $this->assertSame($first, $returned);
        $this->assertSame($first, $form->getFieldset('details'));
    }

    public function testAddAndGetFieldset(): void
    {
        $form = $this->createForm();
        $fieldset = new FormFieldset('details');
        $form->addFieldset($fieldset);

        $this->assertTrue($form->hasFieldset('details'));
        $this->assertSame($fieldset, $form->getFieldset('details'));
    }

    public function testRemoveFieldset(): void
    {
        $form = $this->createForm();
        $form->addFieldset(new FormFieldset('details'));
        $form->removeFieldset('details');

        $this->assertFalse($form->hasFieldset('details'));
    }

    // ---- lookup failures ----

    public static function formLookupFailureProvider(): iterable
    {
        yield 'getFieldset of an unknown fieldset' => [
            static fn(Form $form) => $form->getFieldset('ghost'),
            'Fieldset contact.ghost not found',
        ];
        yield 'getFormRow of an unknown row' => [
            static fn(Form $form) => $form->getFormRow('ghost'),
            'Field contact.ghost not found',
        ];
        yield 'getFormRow in an unknown fieldset' => [
            static fn(Form $form) => $form->getFormRow('name', 'ghost'),
            'Fieldset contact.ghost not found',
        ];
        yield 'getFormRow of a row living in another fieldset' => [
            static fn(Form $form) => $form->getFormRow('city', 'main'),
            'Field contact.city not found',
        ];
        yield 'getButton of an unknown button' => [
            static fn(Form $form) => $form->getButton('ghost'),
            'Button contact.ghost not found',
        ];
        yield 'addFormRow into an unknown fieldset' => [
            static fn(Form $form) => $form->addFormRow(new FormRow('zip'), 'ghost'),
            'Fieldset contact.ghost not found',
        ];
        yield 'removeFormRow from an unknown fieldset' => [
            static fn(Form $form) => $form->removeFormRow('name', 'ghost'),
            'Fieldset contact.ghost not found',
        ];
    }

    #[DataProvider('formLookupFailureProvider')]
    public function testLookupFailuresThrow(Closure $call, string $message): void
    {
        $form = $this->createPopulatedForm();

        $this->expectException(FormException::class);
        $this->expectExceptionMessage($message);

        $call($form);
    }

    public static function missingMainFieldsetProvider(): iterable
    {
        yield 'addFormRow' => [static fn(Form $form) => $form->addFormRow(new FormRow('name'))];
        yield 'makeFormRow' => [static fn(Form $form) => $form->makeFormRow('name')];
    }

    #[DataProvider('missingMainFieldsetProvider')]
    public function testVisibleRowWithoutFieldsetNeedsAMainFieldset(Closure $call): void
    {
        $form = $this->createForm('contact');
        $form->makeFormFieldset('extra');

        $this->expectException(FormException::class);
        $this->expectExceptionMessage('Fieldset contact.main not found');

        $call($form);
    }

    // ---- form rows ----

    public function testMakeFormRowCreatesTheRowInMainByDefault(): void
    {
        $form = $this->createForm();
        $form->makeFormFieldset('main');
        $form->makeFormFieldset('extra');

        $row = $form->makeFormRow('name');

        $this->assertSame($row, $form->getFieldset('main')->getFormRow('name'));
        $this->assertFalse($form->hasFormRow('name', 'extra'));
    }

    public function testMakeFormRowCreatesTheRowInTheNamedFieldset(): void
    {
        $form = $this->createForm();
        $form->makeFormFieldset('main');
        $form->makeFormFieldset('extra');

        $row = $form->makeFormRow('city', 'extra');

        $this->assertSame($row, $form->getFieldset('extra')->getFormRow('city'));
        $this->assertFalse($form->hasFormRow('city', 'main'));
    }

    public function testMakeFormRowReturnsAnExistingRow(): void
    {
        $form = $this->createPopulatedForm();
        $city = $form->getFieldset('extra')->getFormRow('city');
        $id = $form->getFormRow('id');

        $this->assertSame($city, $form->makeFormRow('city'));
        $this->assertSame($id, $form->makeFormRow('id'));
        $this->assertSame(['name', 'city', 'id'], $form->getFormRowNames());
    }

    public function testGetFormRowScopesTheLookupToTheNamedFieldset(): void
    {
        $form = $this->createForm();
        $form->makeFormFieldset('main');
        $form->makeFormFieldset('extra');
        $inMain = $form->addFormRow(new FormRow('note'));
        $inExtra = $form->addFormRow(new FormRow('note'), 'extra');

        $this->assertNotSame($inMain, $inExtra);
        $this->assertSame($inMain, $form->getFormRow('note'));
        $this->assertSame($inExtra, $form->getFormRow('note', 'extra'));
    }

    public function testAddFieldToFieldset(): void
    {
        $form = $this->createForm();
        $form->addFieldset(new FormFieldset('main'));

        $row = new FormRow('name');
        $row->setField(new Text('name'));
        $form->addFormRow($row, 'main');

        $this->assertTrue($form->hasFormRow('name'));
    }

    public function testAddFieldDefaultsToMainFieldset(): void
    {
        $form = $this->createForm();
        $form->addFieldset(new FormFieldset('main'));

        $row = new FormRow('name');
        $row->setField(new Text('name'));
        $form->addFormRow($row);

        $this->assertTrue($form->hasFormRow('name', 'main'));
    }

    public function testAddFormRowReturnsTheRowAlreadyInTheFieldset(): void
    {
        $form = $this->createForm();
        $form->makeFormFieldset('main');
        $first = $form->addFormRow(new FormRow('name'));

        $this->assertSame($first, $form->addFormRow(new FormRow('name')));
        $this->assertSame(['name'], $form->getFormRowNames());
    }

    public function testHiddenRowIsKeptOutsideTheFieldsets(): void
    {
        $form = $this->createForm();
        $form->makeFormFieldset('main');
        $hidden = $this->hiddenRow('id');

        $this->assertSame($hidden, $form->addFormRow($hidden));
        $this->assertFalse($form->getFieldset('main')->hasFormRow('id'));
        $this->assertSame(['id' => $hidden], $form->getFormRows());
        $this->assertSame($hidden, $form->getFormRow('id'));
    }

    public function testHiddenRowGoesIntoAnExplicitFieldset(): void
    {
        $form = $this->createForm();
        $form->makeFormFieldset('main');
        $form->makeFormFieldset('extra');

        $form->addFormRow($this->hiddenRow('id'), 'extra');

        $this->assertTrue($form->hasFormRow('id', 'extra'));
        $this->assertSame([], $form->getFormRows());
    }

    public static function hasFormRowProvider(): iterable
    {
        yield 'row of main' => ['name', '', true];
        yield 'row of a secondary fieldset' => ['city', '', true];
        yield 'hidden row' => ['id', '', true];
        yield 'unknown row' => ['zip', '', false];
        yield 'row in the named fieldset' => ['city', 'extra', true];
        yield 'row of another fieldset' => ['city', 'main', false];
        yield 'hidden row belongs to no fieldset' => ['id', 'main', false];
        yield 'unknown fieldset answers false' => ['name', 'ghost', false];
    }

    #[DataProvider('hasFormRowProvider')]
    public function testHasFormRow(string $name, string $fieldsetName, bool $expected): void
    {
        $form = $this->createPopulatedForm();

        $this->assertSame($expected, $form->hasFormRow($name, $fieldsetName));
    }

    public function testRemoveField(): void
    {
        $form = $this->createForm();
        $form->addFieldset(new FormFieldset('main'));

        $row = new FormRow('name');
        $row->setField(new Text('name'));
        $form->addFormRow($row, 'main');

        $form->removeFormRow('name');

        $this->assertFalse($form->hasFormRow('name'));
    }

    public static function removeFormRowProvider(): iterable
    {
        yield 'row of a secondary fieldset' => ['city', ['name', 'id']];
        yield 'hidden row' => ['id', ['name', 'city']];
        yield 'unknown row is a no-op' => ['zip', ['name', 'city', 'id']];
    }

    #[DataProvider('removeFormRowProvider')]
    public function testRemoveFormRowSearchesFieldsetsThenHiddenRows(string $name, array $remaining): void
    {
        $form = $this->createPopulatedForm();

        $form->removeFormRow($name);

        $this->assertSame($remaining, $form->getFormRowNames());
    }

    public function testRemoveFormRowFromANamedFieldsetLeavesOtherFieldsetsAlone(): void
    {
        $form = $this->createForm();
        $form->makeFormFieldset('main');
        $form->makeFormFieldset('extra');
        $form->addFormRow(new FormRow('note'));
        $form->addFormRow(new FormRow('note'), 'extra');

        $form->removeFormRow('note', 'extra');

        $this->assertTrue($form->hasFormRow('note', 'main'));
        $this->assertFalse($form->hasFormRow('note', 'extra'));
    }

    public function testGetFormRowNamesListsFieldsetRowsThenHiddenRows(): void
    {
        $form = $this->createForm();
        $form->addFormRow($this->hiddenRow('id'));
        $form->makeFormFieldset('main');
        $form->makeFormFieldset('extra');
        $form->addFormRow(new FormRow('city'), 'extra');

        $row1 = new FormRow('name');
        $row1->setField(new Text('name'));
        $form->addFormRow($row1, 'main');

        $row2 = new FormRow('email');
        $row2->setField(new Email('email'));
        $form->addFormRow($row2, 'main');

        $this->assertSame(['name', 'email', 'city', 'id'], $form->getFormRowNames());
    }

    // ---- buttons ----

    public function testAddAndGetButton(): void
    {
        $form = $this->createForm();
        $button = new FormButton('submit');
        $button->setText('Submit');
        $form->addButton($button);

        $this->assertTrue($form->hasButton('submit'));
        $this->assertSame($button, $form->getButton('submit'));
    }

    public function testAddButtonKeepsTheFirstButtonOfAName(): void
    {
        $form = $this->createForm();
        $first = $form->addButton((new FormButton('submit'))->setText('Send'));

        $this->assertSame($first, $form->addButton((new FormButton('submit'))->setText('Go')));
        $this->assertSame('Send', $form->toData()['buttons']['submit']['text']);
    }

    public function testRemoveButton(): void
    {
        $form = $this->createForm();
        $form->addButton(new FormButton('submit'));
        $form->removeButton('submit');

        $this->assertFalse($form->hasButton('submit'));
    }

    // ---- filter / validate / submit ----

    public function testFilterAndValidate(): void
    {
        $form = $this->createForm();
        $form->addFieldset(new FormFieldset('main'));

        $row = new FormRow('name');
        $field = new Text('name');
        $row->setField($field);
        $form->addFormRow($row, 'main');

        $data = new FormData(['name' => '  John  ']);
        $form->setData($data);

        $form->filter();

        $this->assertSame('John', $data->get('name'));
    }

    public function testFilterCoversEveryFieldsetAndHiddenRows(): void
    {
        $form = $this->createPopulatedForm();
        $data = new FormData(['name' => '  Ada ', 'city' => ' Paris ', 'id' => ' 7 ']);
        $form->setData($data);

        $form->filter();

        $this->assertSame(['name' => 'Ada', 'city' => 'Paris', 'id' => '7'], $data->all());
        $this->assertSame('Paris', $form->getFormRow('city')->getField()->getValue());
        $this->assertSame('7', $form->getFormRow('id')->getField()->getValue());
    }

    public function testValidateCollectsLabelledErrorsFromEveryFieldsetThenHiddenRows(): void
    {
        $form = $this->createPopulatedForm();
        $form->getFormRow('name')->withRequired();
        $form->getFormRow('id')->withRequired();
        $form->getFormRow('city')->getField()->addRule(
            (new CallbackRule())->setCallback(
                static function (FieldInterface $field, FormData $data, string $message, ?FormError $code): void {
                    if ('Atlantis' === $field->getValue()) {
                        throw new RuleException('Unknown city', $code);
                    }
                },
            ),
        );

        $form->init(new FormData(['name' => '', 'city' => 'Atlantis', 'id' => '']));
        $form->validate();

        $this->assertSame([
            [FormError::REQUIRED, '<strong>Name</strong>: This field is required'],
            [FormError::CALLBACK_FAILED, '<strong>City</strong>: Unknown city'],
            [FormError::REQUIRED, 'This field is required'],
        ], $this->errorSummary($form));
    }

    public function testValidateKeepsErrorsEmptyWhenEveryRowPasses(): void
    {
        $form = $this->createPopulatedForm();
        $form->getFormRow('name')->withRequired();
        $form->getFormRow('id')->withRequired();

        $form->init(new FormData(['name' => 'Ada', 'city' => '', 'id' => '7']));
        $form->validate();

        $this->assertSame([], $form->getErrors());
    }

    public function testSubmitWithValidData(): void
    {
        $form = $this->createForm();
        $form->addFieldset(new FormFieldset('main'));

        $row = new FormRow('name');
        $field = new Text('name');
        $field->setValue('John');
        $row->setField($field);
        $form->addFormRow($row, 'main');

        $data = new FormData(['name' => 'John']);
        $form->setData($data);

        $result = $form->submit();
        $this->assertTrue($result);
        $this->assertEmpty($form->getErrors());
    }

    public function testSubmitWithInvalidData(): void
    {
        $form = $this->createForm();
        $form->addFieldset(new FormFieldset('main'));

        $row = new FormRow('name');
        $row->withRequired();
        $field = new Text('name');
        $field->setValue('');
        $row->setField($field);
        $form->addFormRow($row, 'main');

        $data = new FormData(['name' => '']);
        $form->setData($data);

        $result = $form->submit();
        $this->assertFalse($result);
        $this->assertSame([[FormError::REQUIRED, 'This field is required']], $this->errorSummary($form));
    }

    public function testSubmitFiltersBeforeValidating(): void
    {
        $form = $this->createForm('contact');
        $form->makeFormFieldset('main');
        $form->addFormRow($this->textRow('name', 'Name'))->withRequired();

        // init() fills the raw "   ", which is not empty for the required rule
        $form->init(new FormData(['name' => '   ']));

        $this->assertFalse($form->submit());
        $this->assertSame('', $form->getData()->get('name'));
        $this->assertSame(
            [[FormError::REQUIRED, '<strong>Name</strong>: This field is required']],
            $this->errorSummary($form),
        );
    }

    // ---- init lifecycle ----

    public function testInitFillsValuesAcrossFieldsetsAndHiddenRows(): void
    {
        $form = $this->createPopulatedForm();
        $form->getFormRow('city')->getField()->setDefault('Paris');
        $data = new FormData(['name' => 'Ada', 'id' => '7']);

        $form->init($data);

        $this->assertSame($data, $form->getData());
        $this->assertSame('Ada', $form->getFormRow('name')->getField()->getValue());
        $this->assertSame('Paris', $form->getFormRow('city')->getField()->getValue());
        $this->assertSame('7', $form->getFormRow('id')->getField()->getValue());
        $this->assertSame(['name' => 'Ada', 'id' => '7', 'city' => 'Paris'], $data->all());
    }

    public function testInitDropsEmptyFieldsetsAndPutsMainFirstAndCaptchaLast(): void
    {
        $form = $this->createForm();
        foreach (['captcha', 'notes', 'extra', 'main'] as $name) {
            $form->makeFormFieldset($name);
        }
        $form->makeFormRow('code', 'captcha');
        $form->makeFormRow('city', 'extra');
        $form->makeFormRow('name', 'main');

        $form->init(new FormData());

        $this->assertSame(['main', 'extra', 'captcha'], array_keys($form->getFieldsets()));
    }

    public function testInitOnAFormWithoutRowsLeavesNoFieldset(): void
    {
        $form = $this->createForm('contact');

        $form->init(new FormData());

        $this->assertSame([], $form->getFieldsets());
        $this->assertArrayNotHasKey('fieldsets', $form->toData());
    }

    public function testInitPreparesRowsAndDropsTheOnesThatRefuse(): void
    {
        $form = $this->createForm();
        $form->makeFormFieldset('main');
        $form->makeFormFieldset('gone');
        $form->addFormRow(new FormRow('name'))->withDisabled();
        $form->addFormRow($this->refusingRow('secret'));
        $form->addFormRow($this->refusingRow('lonely'), 'gone');
        $form->addFormRow(new HiddenRow('id'));
        $form->addFormRow($this->refusingHiddenRow('token'));

        $form->init(new FormData());

        $this->assertSame(['name', 'id'], $form->getFormRowNames());
        $this->assertFalse($form->hasFieldset('gone'));
        $this->assertTrue($form->toData()['fieldsets']['main']['fields']['name']['static']);
    }

    public function testInitRunsTheHooksAroundPopulate(): void
    {
        $form = new class ('contact') extends Form {
            protected function onBeforeInit(FormData $data): void
            {
                if (false === $data->has('name')) {
                    $data->set('name', 'Anonymous');
                }
            }

            protected function onAfterPopulate(): void
            {
                // only works because populate() created the main fieldset
                $this->makeFormRow('name')->setField(new Text('name'));
            }
        };

        $form->init(new FormData());

        $this->assertSame(['main'], array_keys($form->getFieldsets()));
        $this->assertSame('Anonymous', $form->getFormRow('name')->getField()->getValue());
    }

    public function testEachSubmitReportsOnlyItsOwnErrors(): void
    {
        $form = $this->createForm('contact');
        $form->makeFormFieldset('main');
        $form->addFormRow($this->textRow('name', 'Name'))->withRequired();
        $form->init(new FormData(['name' => '']));

        $this->assertFalse($form->submit());
        $this->assertCount(1, $form->getErrors());

        $form->getData()->set('name', 'Ada');
        $this->assertTrue($form->submit(), 'a fixed value passes');
        $this->assertSame([], $form->getErrors());

        $form->getData()->set('name', '');
        $this->assertFalse($form->submit());
        $this->assertCount(1, $form->getErrors(), 'one error, not the sum of every submit');
    }

    public function testGetValueReadsTheFieldValue(): void
    {
        $form = $this->createForm('contact');
        $form->makeFormFieldset('main');
        $form->addFormRow($this->textRow('name', 'Name'));
        $form->init(new FormData(['name' => 'Ada']));

        $this->assertSame('Ada', $form->getValue('name'));
    }

    public function testAddingAHiddenRowTwiceReturnsTheStoredOne(): void
    {
        $form = $this->createForm();
        $first = $form->addFormRow($this->hiddenRow('id'));

        $second = $form->addFormRow($this->hiddenRow('id'));

        $this->assertSame($first, $second);
        $this->assertSame($first, $form->getFormRow('id'));
    }

    public function testARefusingHiddenRowIsDroppedNotTheVisibleRowOfTheSameName(): void
    {
        $form = $this->createForm('contact');
        $form->makeFormFieldset('main');
        $visible = $form->addFormRow($this->textRow('token', 'Token'));
        $refusing = new class ('token') extends HiddenRow {
            public function onPrepare(): bool
            {
                return false;
            }
        };
        $form->addFormRow($refusing);

        $form->init(new FormData(['token' => 'x']));

        $this->assertSame($visible, $form->getFieldset('main')->getFormRow('token'));
        $this->assertSame([], array_keys($form->toData()['fields'] ?? []), 'the hidden row is gone');
    }
}
