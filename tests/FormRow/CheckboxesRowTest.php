<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\FormRow;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Checkbox;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\FormRow\Checkboxes;
use JDZ\Form\FormValidationError;

class CheckboxesRowTest extends TestCase
{
    #[DataProvider('submittedValues')]
    public function testOnFillValuesChecksTheSubmittedItems(array $submitted, array $checkedList, array $checked): void
    {
        $row = $this->colors();

        $row->onFillValues(new FormData($submitted));

        $this->assertSame($checkedList, $row->getCheckedList());
        $this->assertSame($checked, $this->checkedFlags($row->toData()));
    }

    public static function submittedValues(): array
    {
        return [
            'comma-separated string' => [['colors' => 'r,b'], ['r', 'b'], [true, false, true]],
            'single string' => [['colors' => 'g'], ['g'], [false, true, false]],
            'list' => [['colors' => ['g', 'b']], ['g', 'b'], [false, true, true]],
            'keyed array is reindexed' => [['colors' => ['x' => 'b', 'y' => 'r']], ['b', 'r'], [true, false, true]],
            'unknown value checks nothing' => [['colors' => 'z'], ['z'], [false, false, false]],
            'empty string' => [['colors' => ''], [], [false, false, false]],
            'empty list' => [['colors' => []], [], [false, false, false]],
            'missing key' => [[], [], [false, false, false]],
            // a value set by code: it used to be a TypeError
            'an int' => [['colors' => 7], ['7'], [false, false, false]],
        ];
    }

    public function testOnFillValuesUnchecksItemsNoLongerSubmitted(): void
    {
        $row = $this->colors();
        $row->onFillValues(new FormData(['colors' => 'r,g']));

        $row->onFillValues(new FormData(['colors' => 'b']));

        $this->assertSame(['b'], $row->getCheckedList());
        $this->assertSame([false, false, true], $this->checkedFlags($row->toData()));
    }

    public function testSingleValueRowKeepsOnlyTheFirstSubmittedValue(): void
    {
        $row = new Checkboxes('colors');
        $row->withArrayName(false);
        $row->addItem($this->box('colors', 'r', 'Red'))
            ->addItem($this->box('colors', 'g', 'Green'))
            ->addItem($this->box('colors', 'b', 'Blue'));

        $row->onFillValues(new FormData(['colors' => 'b,r']));
        $data = $row->toData();

        $this->assertSame(['b'], $row->getCheckedList());
        $this->assertSame([false, false, true], $this->checkedFlags($data));
        $this->assertSame(['colors', 'colors', 'colors'], array_map(static fn (array $item): string => $item['attrs']['name'], $data['list']));
    }

    #[DataProvider('requiredFailures')]
    public function testRequiredRowWithNothingCheckedFails(string $labelText, ?string $customMessage, string $message): void
    {
        $row = $this->colors();
        $row->setLabelText($labelText)->withRequired();
        if (null !== $customMessage) {
            $row->setRequiredErrorMessage($customMessage);
        }
        $data = new FormData(['colors' => '']);
        $row->onFillValues($data);

        $this->assertFalse($row->validate($data));

        $errors = $row->getErrors();
        $this->assertCount(1, $errors);
        $this->assertInstanceOf(FormValidationError::class, $errors[0]);
        $this->assertSame(FormError::REQUIRED, $errors[0]->code);
        $this->assertSame($message, $errors[0]->message);
    }

    public static function requiredFailures(): array
    {
        return [
            'default message with label' => ['Colors', null, '<strong>Colors</strong>: This field is required'],
            'default message without label' => ['', null, 'This field is required'],
            'custom message with label' => ['Colors', 'Pick at least one', '<strong>Colors</strong>: Pick at least one'],
        ];
    }

    #[DataProvider('passingValidations')]
    public function testValidatePasses(bool $required, array $submitted): void
    {
        $row = $this->colors();
        $row->withRequired($required);
        $data = new FormData($submitted);
        $row->onFillValues($data);

        $this->assertTrue($row->validate($data));
        $this->assertSame([], $row->getErrors());
    }

    public static function passingValidations(): array
    {
        return [
            'required, one checked' => [true, ['colors' => ['g']]],
            'required, several checked' => [true, ['colors' => 'r,b']],
            'optional, nothing checked' => [false, []],
        ];
    }

    public function testToDataOfADefaultRow(): void
    {
        $this->assertSame([
            'renderer' => 'checkboxes',
            'attrs' => ['class' => 'form-field checkbox', 'data-id' => 'colors'],
            'name' => 'colors',
            'field' => null,
            'prefix' => '',
            'boxes' => 'checkbox',
            'list' => [
                $this->renderedBox('colors[]', 'r', 'Red'),
                $this->renderedBox('colors[]', 'g', 'Green'),
                $this->renderedBox('colors[]', 'b', 'Blue'),
            ],
        ], $this->colors()->toData());
    }

    public function testToDataOfAFullyConfiguredRow(): void
    {
        $row = $this->colors();
        $row->setPrefix('opts')
            ->setLabelText('Colors')
            ->withRequired()
            ->withVertical()
            ->setNbCols(3)
            ->setMaxSelection(2);
        $row->onFillValues(new FormData(['colors' => 'g']));

        $expected = [
            'renderer' => 'checkboxes',
            'attrs' => ['class' => 'form-field vertical required checkbox', 'data-id' => 'colors'],
            'name' => 'colors',
            'required' => true,
            'label' => 'Colors',
            'field' => null,
            'prefix' => 'opts',
            'vertical' => true,
            'nbCols' => 3,
            'maxSelection' => 2,
            'boxes' => 'checkbox',
            'list' => [
                $this->renderedBox('opts[colors][]', 'r', 'Red'),
                $this->renderedBox('opts[colors][]', 'g', 'Green', true),
                $this->renderedBox('opts[colors][]', 'b', 'Blue'),
            ],
        ];

        $this->assertSame($expected, $row->toData());
        // rendering mutates the style list: a second render must be identical
        $this->assertSame($expected, $row->toData());
    }

    #[DataProvider('layouts')]
    public function testLayout(bool $vertical, int $nbCols, int $maxSelection, array $attrs, array $layoutKeys): void
    {
        $row = $this->colors();
        $row->withVertical($vertical)->setNbCols($nbCols)->setMaxSelection($maxSelection);

        $data = $row->toData();

        $this->assertSame($attrs, $data['attrs']);
        $this->assertSame($layoutKeys, array_intersect_key($data, array_flip(['vertical', 'nbCols', 'maxSelection'])));
    }

    public static function layouts(): array
    {
        return [
            'single column, unlimited' => [
                false, 1, 0,
                ['class' => 'form-field checkbox', 'data-id' => 'colors'],
                [],
            ],
            'grid with a selection cap' => [
                false, 3, 2,
                ['class' => 'form-field checkbox', 'data-cols' => 3, 'data-max-selection' => 2, 'data-id' => 'colors'],
                ['nbCols' => 3, 'maxSelection' => 2],
            ],
            'vertical drops the grid data attributes' => [
                true, 3, 2,
                ['class' => 'form-field vertical checkbox', 'data-id' => 'colors'],
                ['vertical' => true, 'nbCols' => 3, 'maxSelection' => 2],
            ],
        ];
    }

    #[DataProvider('boxStyles')]
    public function testBoxesStyleIsDroppedWhenReadonly(string $boxes, bool $readonly, string $class): void
    {
        $row = $this->colors();
        $row->setBoxes($boxes)->withReadonly($readonly);

        $data = $row->toData();

        $this->assertSame($class, $data['attrs']['class']);
        $this->assertSame($boxes, $data['boxes']);
    }

    public static function boxStyles(): array
    {
        return [
            'checkbox' => ['checkbox', false, 'form-field checkbox'],
            'radio' => ['radio', false, 'form-field radio'],
            'readonly' => ['checkbox', true, 'form-field readonly'],
        ];
    }

    #[DataProvider('staticValues')]
    public function testStaticReadonlyRowRendersTheCheckedLabels(array $submitted, string $staticValue): void
    {
        $row = $this->colors();
        $row->withStatic()->withReadonly();
        $row->onFillValues(new FormData($submitted));

        $data = $row->toData();

        $this->assertTrue($data['static']);
        $this->assertSame($staticValue, $data['staticValue']);
    }

    public static function staticValues(): array
    {
        return [
            'labels follow the list order' => [['colors' => 'b,r'], 'Red, Blue'],
            'single' => [['colors' => ['g']], 'Green'],
            'nothing checked' => [[], ''],
        ];
    }

    public function testDisabledItemsKeepTheirPlaceByDefault(): void
    {
        $row = $this->colors();
        $row->areDisabled(['r']);

        $this->assertSame(['r*', 'g', 'b'], $this->renderedValues($row->toData()));
    }

    public function testDisabledItemsMoveToTheEndInTheirOriginalOrder(): void
    {
        $row = $this->colors();
        $row->areDisabled(['r', 'g'])->withDisabledAtTheEnd();

        $this->assertSame(['b', 'r*', 'g*'], $this->renderedValues($row->toData()));
    }

    public function testAreDisabledReEnablesItemsNotListed(): void
    {
        $row = $this->colors();
        $row->areDisabled(['r', 'g'])->withDisabledAtTheEnd();

        $row->areDisabled(['b']);

        $this->assertSame(['r', 'g', 'b*'], $this->renderedValues($row->toData()));
    }

    public function testPrefixSetAfterTheItemsStillReachesThem(): void
    {
        $row = $this->colors();
        $row->setPrefix('opts');

        $names = array_map(static fn (array $item): string => $item['attrs']['name'], $row->toData()['list']);

        $this->assertSame(['opts[colors][]', 'opts[colors][]', 'opts[colors][]'], $names);
    }

    public function testItemsGivenThroughSetListGetThePrefixAndArrayName(): void
    {
        $row = new Checkboxes('colors');
        $row->setPrefix('opts')->setList([$this->box('colors', 'r', 'Red')]);

        $this->assertSame('opts[colors][]', $row->toData()['list'][0]['attrs']['name']);
    }

    private function colors(): Checkboxes
    {
        $row = new Checkboxes('colors');
        $row->addItem($this->box('colors', 'r', 'Red'))
            ->addItem($this->box('colors', 'g', 'Green'))
            ->addItem($this->box('colors', 'b', 'Blue'));
        return $row;
    }

    private function box(string $name, string $value, string $label): Checkbox
    {
        $box = new Checkbox($name);
        $box->uid = $name . '-' . $value;
        $box->setCheckboxValue($value)->setCheckboxLabel($label);
        return $box;
    }

    private function renderedBox(string $inputName, string $value, string $label, bool $checked = false): array
    {
        $attrs = [
            'id' => 'colors-' . $value,
            'name' => $inputName,
            'type' => 'checkbox',
            'value' => $value,
        ];
        if ($checked) {
            $attrs['checked'] = 'checked';
        }

        return [
            'renderer' => 'checkbox',
            'attrs' => $attrs,
            'name' => 'colors',
            'value' => $value,
            'label' => $label,
            'tip' => '',
        ];
    }

    /**
     * @return list<bool> one flag per rendered item, in rendering order
     */
    private function checkedFlags(array $data): array
    {
        return array_map(static fn (array $item): bool => isset($item['attrs']['checked']), $data['list']);
    }

    /**
     * @return list<string> rendered values in rendering order, disabled ones suffixed with *
     */
    private function renderedValues(array $data): array
    {
        return array_map(
            static fn (array $item): string => $item['attrs']['value'] . (isset($item['attrs']['disabled']) ? '*' : ''),
            $data['list']
        );
    }

    public function testEachValidationReportsOnlyItsOwnErrors(): void
    {
        $row = $this->colors();
        $row->withRequired();

        $empty = new FormData(['colors' => '']);
        $row->onFillValues($empty);
        $this->assertFalse($row->validate($empty));
        $this->assertFalse($row->validate($empty));
        $this->assertCount(1, $row->getErrors());

        $checked = new FormData(['colors' => 'red']);
        $row->onFillValues($checked);
        $this->assertTrue($row->validate($checked));
        $this->assertSame([], $row->getErrors());
    }

    public function testArrayNameSwitchedOffAfterTheItemsReachesThem(): void
    {
        $row = $this->colors();
        $row->withArrayName(false);

        $names = array_column(array_column($row->toData()['list'], 'attrs'), 'name');

        $this->assertNotContains('colors[]', $names);
    }
}
