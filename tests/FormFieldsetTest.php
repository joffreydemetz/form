<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\FormFieldset;
use JDZ\Form\FormRow;
use JDZ\Form\Field\Text;
use JDZ\Form\Exception\FormException;

class FormFieldsetTest extends TestCase
{
    /**
     * @param list<string> $rowNames
     */
    private function createFieldset(array $rowNames, string $name = 'main'): FormFieldset
    {
        $fieldset = new FormFieldset($name);
        foreach ($rowNames as $rowName) {
            $fieldset->addFormRow(new FormRow($rowName));
        }
        return $fieldset;
    }

    /**
     * Rendered row order, each row with the position it renders (0 = none).
     *
     * @return array<string, int>
     */
    private function renderedPositions(FormFieldset $fieldset): array
    {
        $positions = [];
        foreach ($fieldset->toData()['fields'] ?? [] as $name => $row) {
            $positions[$name] = $row['position'] ?? 0;
        }
        return $positions;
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

    // ---- rows ----

    public function testAddAndGetField(): void
    {
        $fieldset = new FormFieldset('main');
        $row = new FormRow('name');
        $row->setField(new Text('name'));

        $fieldset->addFormRow($row);

        $this->assertTrue($fieldset->hasFormRow('name'));
        $this->assertSame($row, $fieldset->getFormRow('name'));
    }

    public function testAddFormRowAttachesTheRowAndNumbersIt(): void
    {
        $fieldset = new FormFieldset('main');
        $first = new FormRow('first');
        $second = new FormRow('second');

        $fieldset->addFormRow($first);
        $fieldset->addFormRow($second);

        $this->assertSame($fieldset, $first->getFieldset());
        $this->assertSame(1, $first->getPosition());
        $this->assertSame(2, $second->getPosition());
    }

    public function testAddFormRowKeepsTheFirstRowOfAName(): void
    {
        $fieldset = new FormFieldset('main');
        $first = new FormRow('a');
        $duplicate = new FormRow('a');
        $fieldset->addFormRow($first);

        $this->assertSame($first, $fieldset->addFormRow($duplicate));
        $this->assertNull($duplicate->getFieldset());
        $this->assertSame(0, $duplicate->getPosition());

        // the ignored duplicate did not consume a position
        $fieldset->addFormRow(new FormRow('b'));
        $this->assertSame(['a' => 1, 'b' => 2], $this->renderedPositions($fieldset));
    }

    public function testRemoveField(): void
    {
        $fieldset = new FormFieldset('main');
        $row = new FormRow('name');
        $row->setField(new Text('name'));
        $fieldset->addFormRow($row);

        $fieldset->removeFormRow('name');

        $this->assertFalse($fieldset->hasFormRow('name'));
    }

    public static function unknownRowProvider(): iterable
    {
        yield 'getFormRow' => [static fn(FormFieldset $fieldset) => $fieldset->getFormRow('ghost')];
        yield 'setFormRowPositions' => [static fn(FormFieldset $fieldset) => $fieldset->setFormRowPositions(['a', 'ghost'])];
        yield 'setFormRowPosition of an unknown row' => [static fn(FormFieldset $fieldset) => $fieldset->setFormRowPosition('ghost', 1)];
        yield 'setFormRowPositionAfter an unknown row' => [static fn(FormFieldset $fieldset) => $fieldset->setFormRowPositionAfter('a', 'ghost')];
        yield 'setFormRowPositionBefore an unknown row' => [static fn(FormFieldset $fieldset) => $fieldset->setFormRowPositionBefore('a', 'ghost')];
    }

    #[DataProvider('unknownRowProvider')]
    public function testUnknownRowThrows(Closure $call): void
    {
        $fieldset = $this->createFieldset(['a', 'b']);

        $this->expectException(FormException::class);
        $this->expectExceptionMessage('Field main.ghost not found in Fieldset main');

        $call($fieldset);
    }

    // ---- positions ----

    public function testSetFormRowPositionsRestartsTheSequence(): void
    {
        $fieldset = $this->createFieldset(['a', 'b']);

        $fieldset->setFormRowPositions(['b', 'a']);
        $fieldset->addFormRow(new FormRow('c'));

        $this->assertSame(['b' => 1, 'a' => 2, 'c' => 3], $this->renderedPositions($fieldset));
    }

    public static function setFormRowPositionProvider(): iterable
    {
        yield 'first' => [['a', 'b', 'c'], 'c', 'first', 'before', ['c' => 1, 'a' => 2, 'b' => 3]];
        yield 'first overrides the direction' => [['a', 'b', 'c'], 'c', 'first', 'after', ['c' => 1, 'a' => 2, 'b' => 3]];
        yield 'last' => [['a', 'b', 'c'], 'a', 'last', 'after', ['b' => 1, 'c' => 2, 'a' => 3]];
        yield 'last overrides the direction' => [['a', 'b', 'c'], 'a', 'last', 'before', ['b' => 1, 'c' => 2, 'a' => 3]];
        yield 'numeric, before' => [['a', 'b', 'c', 'd'], 'd', 2, 'before', ['a' => 1, 'd' => 2, 'b' => 3, 'c' => 4]];
        yield 'numeric string is cast' => [['a', 'b', 'c', 'd'], 'd', '2', 'before', ['a' => 1, 'd' => 2, 'b' => 3, 'c' => 4]];
        yield 'numeric, after' => [['a', 'b', 'c', 'd'], 'a', 3, 'after', ['b' => 1, 'c' => 2, 'a' => 3, 'd' => 4]];
    }

    #[DataProvider('setFormRowPositionProvider')]
    public function testSetFormRowPosition(array $rows, string $moved, int|string $position, string $direction, array $expected): void
    {
        $fieldset = $this->createFieldset($rows);

        $fieldset->setFormRowPosition($moved, $position, $direction);

        $this->assertSame($expected, $this->renderedPositions($fieldset));
    }

    public static function relativePositionProvider(): iterable
    {
        yield 'after a later row' => ['after', 'a', 'b', ['b' => 1, 'a' => 2, 'c' => 3]];
        yield 'after the last row' => ['after', 'a', 'c', ['b' => 1, 'c' => 2, 'a' => 3]];
        yield 'before an earlier row' => ['before', 'c', 'b', ['a' => 1, 'c' => 2, 'b' => 3]];
        yield 'before the first row' => ['before', 'c', 'a', ['c' => 1, 'a' => 2, 'b' => 3]];
    }

    #[DataProvider('relativePositionProvider')]
    public function testSetFormRowPositionRelativeToAnotherRow(string $direction, string $moved, string $offset, array $expected): void
    {
        $fieldset = $this->createFieldset(['a', 'b', 'c']);

        if ('after' === $direction) {
            $fieldset->setFormRowPositionAfter($moved, $offset);
        } else {
            $fieldset->setFormRowPositionBefore($moved, $offset);
        }

        $this->assertSame($expected, $this->renderedPositions($fieldset));
    }

    // ---- onPrepare ----

    public function testOnPrepareRemovesEmptyFieldset(): void
    {
        $fieldset = new FormFieldset('empty');

        $result = $fieldset->onPrepare();

        $this->assertFalse($result);
    }

    public function testOnPrepareKeepsNonEmptyFieldset(): void
    {
        $fieldset = new FormFieldset('main');
        $row = new FormRow('name');
        $row->setField(new Text('name'));
        $fieldset->addFormRow($row);

        $result = $fieldset->onPrepare();

        $this->assertTrue($result);
    }

    public function testOnPrepareDropsRowsThatRefuse(): void
    {
        $fieldset = new FormFieldset('main');
        $fieldset->addFormRow($this->refusingRow('secret'));
        $fieldset->addFormRow(new FormRow('name'));

        $this->assertTrue($fieldset->onPrepare());
        $this->assertSame(['name'], array_keys($fieldset->getFormRows()));
    }

    public function testOnPrepareReportsAFieldsetLeftEmpty(): void
    {
        $fieldset = new FormFieldset('main');
        $fieldset->addFormRow($this->refusingRow('secret'));
        $fieldset->addFormRow($this->refusingRow('token'));

        $this->assertFalse($fieldset->onPrepare());
        $this->assertSame([], $fieldset->getFormRows());
    }

    // ---- toData ----

    public function testToDataWithoutRowsOmitsOptionalKeys(): void
    {
        $fieldset = new FormFieldset('main');

        $this->assertSame([
            'renderer' => 'form.fieldset',
            'attrs' => ['class' => 'form-fieldset', 'data-name' => 'main'],
            'name' => 'main',
        ], $fieldset->toData());
    }

    public function testToDataRendersLabelDescriptionAndRows(): void
    {
        $fieldset = $this->createFieldset(['street', 'city'], 'user.address');
        $fieldset->addStyle('compact');
        $fieldset->setLabel('Address');
        $fieldset->setDescription('Where we send the parcel');

        $this->assertSame([
            'renderer' => 'form.fieldset',
            'attrs' => ['class' => 'form-fieldset compact', 'data-name' => 'user.address'],
            'name' => 'user-address',
            'label' => 'Address',
            'description' => 'Where we send the parcel',
            'fields' => [
                'street' => [
                    'renderer' => 'form.field',
                    'attrs' => ['class' => 'form-field', 'data-id' => 'street'],
                    'position' => 1,
                    'name' => 'street',
                    'field' => null,
                    'prefix' => '',
                ],
                'city' => [
                    'renderer' => 'form.field',
                    'attrs' => ['class' => 'form-field', 'data-id' => 'city'],
                    'position' => 2,
                    'name' => 'city',
                    'field' => null,
                    'prefix' => '',
                ],
            ],
        ], $fieldset->toData());
    }

    public function testToDataRendersRowsInPositionOrder(): void
    {
        $fieldset = $this->createFieldset(['a', 'b', 'c']);

        $fieldset->setFormRowPositions(['c', 'a', 'b']);

        $this->assertSame(['c' => 1, 'a' => 2, 'b' => 3], $this->renderedPositions($fieldset));
    }

    public function testToDataRendersUnpositionedRowsLast(): void
    {
        $fieldset = $this->createFieldset(['a', 'b', 'c']);
        $fieldset->getFormRow('a')->setPosition(0);

        $this->assertSame(['b' => 2, 'c' => 3, 'a' => 0], $this->renderedPositions($fieldset));
        $this->assertArrayNotHasKey('position', $fieldset->toData()['fields']['a']);
    }

    public static function movesInEveryDirection(): iterable
    {
        // [operation, moved row, offset row or position, expected order]
        yield 'after a later row'            => ['after', 'a', 'b', ['b' => 1, 'a' => 2, 'c' => 3, 'd' => 4]];
        yield 'before a later row'           => ['before', 'a', 'c', ['b' => 1, 'a' => 2, 'c' => 3, 'd' => 4]];
        yield 'after the last row'           => ['after', 'a', 'd', ['b' => 1, 'c' => 2, 'd' => 3, 'a' => 4]];
        yield 'after an earlier row'         => ['after', 'd', 'a', ['a' => 1, 'd' => 2, 'b' => 3, 'c' => 4]];
        yield 'after the row it follows'     => ['after', 'b', 'a', ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4]];
        yield 'a number is the final position, moving down' => ['before', 'a', 3, ['b' => 1, 'c' => 2, 'a' => 3, 'd' => 4]];
        yield 'a number is the final position, moving up'   => ['after', 'd', 1, ['d' => 1, 'a' => 2, 'b' => 3, 'c' => 4]];
    }

    #[DataProvider('movesInEveryDirection')]
    public function testMovesInEveryDirection(string $direction, string $moved, string|int $target, array $expected): void
    {
        $fieldset = $this->createFieldset(['a', 'b', 'c', 'd']);

        if (is_int($target)) {
            $fieldset->setFormRowPosition($moved, $target, $direction);
        } elseif ('after' === $direction) {
            $fieldset->setFormRowPositionAfter($moved, $target);
        } else {
            $fieldset->setFormRowPositionBefore($moved, $target);
        }

        $this->assertSame($expected, $this->renderedPositions($fieldset));
    }

    public function testAPartialOrderPutsTheListedRowsFirstAndKeepsTheRest(): void
    {
        $fieldset = $this->createFieldset(['a', 'b', 'c', 'd']);

        $fieldset->setFormRowPositions(['c', 'a']);
        $fieldset->addFormRow(new FormRow('e'));

        $this->assertSame(['c' => 1, 'a' => 2, 'b' => 3, 'd' => 4, 'e' => 5], $this->renderedPositions($fieldset));
    }
}
