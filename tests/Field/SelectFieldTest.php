<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Select;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\SelectFieldOptgroup;
use JDZ\Form\SelectFieldOption;

class SelectFieldTest extends TestCase
{
    private static function countries(): Select
    {
        $field = new Select('country');
        $field->setUid('country-id');
        $field->setOptions([
            new SelectFieldOption('fr', 'France'),
            new SelectFieldOption('de', 'Germany'),
            new SelectFieldOption('us', 'United States'),
        ]);
        return $field;
    }

    /**
     * Compact view of the rendered options: the value of each option, an optgroup
     * as "label[v1,v2]".
     */
    private static function renderedOrder(array $options): array
    {
        return array_map(
            static fn(array $item): string => 'optgroup' === $item['renderer']
                ? $item['label'] . '[' . implode(',', array_map(static fn(array $o): string => $o['attrs']['value'], $item['options'])) . ']'
                : $item['attrs']['value'],
            $options,
        );
    }

    public function testToDataRendersASingleSelectWithItsPlaceholderAndSelectedOption(): void
    {
        $field = new Select('country');
        $field->setUid('country-id');
        $field->setOptions([
            new SelectFieldOption('', '- Choose -'),
            new SelectFieldOption('fr', 'France'),
            new SelectFieldOption('us', 'United States'),
        ]);
        $field->setValue('fr');

        $this->assertSame([
            'renderer' => 'select',
            'attrs' => ['id' => 'country-id', 'name' => 'country'],
            'name' => 'country',
            'value' => 'fr',
            'selected' => ['fr'],
            'options' => [
                ['renderer' => 'option', 'attrs' => ['value' => ''], 'selected' => false, 'disabled' => false, 'text' => '- Choose -'],
                ['renderer' => 'option', 'attrs' => ['value' => 'fr', 'selected' => 'selected'], 'selected' => true, 'disabled' => false, 'text' => 'France'],
                ['renderer' => 'option', 'attrs' => ['value' => 'us'], 'selected' => false, 'disabled' => false, 'text' => 'United States'],
            ],
        ], $field->toData());
    }

    public function testToDataRendersOptgroupsWithTheSelectionInsideTheGroup(): void
    {
        $field = new Select('language');
        $field->setOptions([
            new SelectFieldOption('en', 'English'),
            (new SelectFieldOptgroup('Europe'))->setOptions([
                new SelectFieldOption('fr', 'French'),
                new SelectFieldOption('de', 'German', false, true),
            ]),
        ]);
        $field->setValue('fr');

        $this->assertSame([
            ['renderer' => 'option', 'attrs' => ['value' => 'en'], 'selected' => false, 'disabled' => false, 'text' => 'English'],
            [
                'renderer' => 'optgroup',
                'attrs' => ['label' => 'Europe'],
                'label' => 'Europe',
                'options' => [
                    ['renderer' => 'option', 'attrs' => ['value' => 'fr', 'selected' => 'selected'], 'selected' => true, 'disabled' => false, 'text' => 'French'],
                    ['renderer' => 'option', 'attrs' => ['value' => 'de', 'disabled' => 'disabled'], 'selected' => false, 'disabled' => true, 'text' => 'German'],
                ],
            ],
        ], $field->toData()['options']);
    }

    public function testRenderedSelectionFollowsTheValueNotThePresetOptionFlag(): void
    {
        $field = new Select('country');
        $field->setOptions([
            new SelectFieldOption('fr', 'France', true),
            new SelectFieldOption('us', 'United States'),
        ]);
        $field->setValue('us');

        $options = $field->toData()['options'];

        $this->assertSame([false, true], array_column($options, 'selected'));
        $this->assertSame(['value' => 'fr'], $options[0]['attrs']);
    }

    public static function selectionProvider(): array
    {
        return [
            'single scalar' => [false, 'de', [false, true, false], 'Germany', false],
            'single value matching no option' => [false, 'xx', [false, false, false], '', false],
            'single keeps a comma inside the value' => [false, 'fr,us', [false, false, false], '', false],
            'single null' => [false, null, [false, false, false], '', true],
            'single empty string' => [false, '', [false, false, false], '', true],
            'multiple comma-separated string' => [true, 'fr,us', [true, false, true], 'France, United States', false],
            'multiple array, texts in option order' => [true, ['us', 'fr'], [true, false, true], 'France, United States', false],
            'multiple single member' => [true, ['de'], [false, true, false], 'Germany', false],
            'multiple empty array' => [true, [], [false, false, false], '', true],
            'multiple empty string' => [true, '', [false, false, false], '', true],
        ];
    }

    #[DataProvider('selectionProvider')]
    public function testValueSelectsOptionsAndDrivesStaticTextAndEmptiness(bool $multiple, mixed $value, array $expectedFlags, string $expectedStatic, bool $expectedEmpty): void
    {
        $field = self::countries();
        $field->withMultiple($multiple);
        $field->setValue($value);

        $this->assertSame($expectedFlags, array_column($field->toData()['options'], 'selected'));
        $this->assertSame($expectedStatic, $field->toStatic());
        $this->assertSame($expectedEmpty, $field->isEmpty());
    }

    public static function attrsProvider(): array
    {
        return [
            'plain select' => [
                static fn(Select $f) => $f,
                [],
            ],
            'size' => [
                static fn(Select $f) => $f->setSize(5),
                ['size' => 5],
            ],
            'size zero is not rendered' => [
                static fn(Select $f) => $f->setSize(0),
                [],
            ],
            'multiple' => [
                static fn(Select $f) => $f->withMultiple(),
                ['multiple' => 'multiple'],
            ],
            'multiple switched back off' => [
                static fn(Select $f) => $f->withMultiple()->withMultiple(false),
                [],
            ],
            'nice without search, default placeholder' => [
                static fn(Select $f) => $f->withNice(),
                ['data-nice' => true, 'data-nice-placeholder' => 'Choose'],
            ],
            'nice with search, default placeholders' => [
                static fn(Select $f) => $f->withNice(true),
                ['data-nice' => true, 'data-nice-search' => true, 'data-nice-search-placeholder' => 'Search', 'data-nice-placeholder' => 'Choose'],
            ],
            'nice with search, custom placeholders' => [
                static fn(Select $f) => $f->withNice(true, 'Pick a country', 'Type to filter'),
                ['data-nice' => true, 'data-nice-search' => true, 'data-nice-search-placeholder' => 'Type to filter', 'data-nice-placeholder' => 'Pick a country'],
            ],
            'nice without search ignores the search placeholder' => [
                static fn(Select $f) => $f->withNice(false, 'Pick', 'Find'),
                ['data-nice' => true, 'data-nice-placeholder' => 'Pick'],
            ],
            'nice with empty placeholders' => [
                static fn(Select $f) => $f->withNice(true, '', ''),
                ['data-nice' => true, 'data-nice-search' => true],
            ],
            'placeholders without nice are not rendered' => [
                static fn(Select $f) => $f->setNicePlaceholder('Pick')->setNiceSearchPlaceholder('Find'),
                [],
            ],
            'size, multiple and nice together' => [
                static fn(Select $f) => $f->withNice(true, 'Pick', 'Find')->withMultiple()->setSize(3),
                ['size' => 3, 'multiple' => 'multiple', 'data-nice' => true, 'data-nice-search' => true, 'data-nice-search-placeholder' => 'Find', 'data-nice-placeholder' => 'Pick'],
            ],
        ];
    }

    #[DataProvider('attrsProvider')]
    public function testToDataRendersSelectAttributes(\Closure $configure, array $expectedExtraAttrs): void
    {
        $field = self::countries();
        $configure($field);

        $this->assertSame(['id' => 'country-id', 'name' => 'country'] + $expectedExtraAttrs, $field->toData()['attrs']);
    }

    public static function postedListProvider(): array
    {
        return [
            'array' => [['de', 'us']],
            'comma-separated string' => ['de,us'],
        ];
    }

    #[DataProvider('postedListProvider')]
    public function testOnFillValuesSelectsPostedOptionsIncludingGroupedOnes(array|string $posted): void
    {
        $us = new SelectFieldOption('us', 'United States');
        $fr = new SelectFieldOption('fr', 'France', true);
        $de = new SelectFieldOption('de', 'Germany');

        $field = new Select('country');
        $field->withMultiple();
        $field->setOptions([$us, (new SelectFieldOptgroup('Europe'))->setOptions([$fr, $de])]);

        $field->onFillValues(new FormData(['country' => $posted]));

        $this->assertSame([true, false, true], [$us->selected, $fr->selected, $de->selected]);
        $this->assertSame('United States, Germany', $field->toStatic());
    }

    public function testOnFillValuesFallsBackToTheDefaultWhenTheFieldIsNotPosted(): void
    {
        $field = self::countries();
        $field->setDefault('us');
        $data = new FormData(['other' => 'x']);

        $field->onFillValues($data);

        $this->assertSame('us', $data->get('country'));
        $this->assertSame([false, false, true], array_map(static fn(SelectFieldOption $o): bool => $o->selected, $field->options));
        $this->assertSame('United States', $field->toStatic());
    }

    public function testOnFillValuesWithAnEmptyPostClearsAPreviousSelection(): void
    {
        $field = self::countries();
        $field->setValue('fr');

        $field->onFillValues(new FormData(['country' => '']));

        $this->assertSame([false, false, false], array_map(static fn(SelectFieldOption $o): bool => $o->selected, $field->options));
        $this->assertTrue($field->isEmpty());
        $this->assertSame('', $field->toStatic());
    }

    public static function emptySelectionProvider(): array
    {
        return [
            'never filled' => [false, null],
            'empty single value' => [false, ''],
            'empty multiple list' => [true, []],
        ];
    }

    #[DataProvider('emptySelectionProvider')]
    public function testRequiredSelectWithNothingSelectedFailsValidation(bool $multiple, mixed $value): void
    {
        $field = self::countries();
        $field->withRequired()->withMultiple($multiple);
        $field->setValue($value);

        $this->assertFalse($field->validate(new FormData()));
        $this->assertCount(1, $field->errors);
        $this->assertSame(FormError::REQUIRED, $field->errors[0]->code);
    }

    public function testRequiredSelectWithASelectionPassesValidation(): void
    {
        $field = self::countries();
        $field->withRequired()->withMultiple();
        $data = new FormData(['country' => ['fr']]);
        $field->onFillValues($data);

        $this->assertTrue($field->validate($data));
        $this->assertSame([], $field->errors);
    }

    public function testDisabledSelectRendersTheSelectedTextsAsStaticValue(): void
    {
        $field = self::countries();
        $field->withMultiple()->withDisabled();
        $field->setValue(['fr', 'us']);

        $data = $field->toData();

        $this->assertSame('true', $data['attrs']['disabled']);
        $this->assertTrue($data['static']);
        $this->assertSame('France, United States', $data['staticValue']);
    }

    public static function disabledAtTheEndProvider(): array
    {
        return [
            'kept in place by default' => [false, ['a', 'b', 'G[g1,g2]', 'c', 'd']],
            'moved after the enabled ones, groups untouched' => [true, ['b', 'G[g1,g2]', 'd', 'a', 'c']],
        ];
    }

    #[DataProvider('disabledAtTheEndProvider')]
    public function testDisabledAtTheEndMovesDisabledTopLevelOptionsLast(bool $disabledAtTheEnd, array $expectedOrder): void
    {
        $field = new Select('letter');
        $field->setOptions([
            new SelectFieldOption('a', 'A', false, true),
            new SelectFieldOption('b', 'B'),
            (new SelectFieldOptgroup('G'))->setOptions([
                new SelectFieldOption('g1', 'G1', false, true),
                new SelectFieldOption('g2', 'G2'),
            ]),
            new SelectFieldOption('c', 'C', false, true),
            new SelectFieldOption('d', 'D'),
        ]);
        $field->withDisabledAtTheEnd($disabledAtTheEnd);

        $this->assertSame($expectedOrder, self::renderedOrder($field->toData()['options']));
    }

    public function testAreDisabledDisablesListedOptionsAndEnablesTheOthers(): void
    {
        $field = new Select('letter');
        $field->setOptions([
            new SelectFieldOption('a', 'A'),
            new SelectFieldOption('b', 'B', false, true),
            new SelectFieldOption('c', 'C'),
        ]);

        $field->areDisabled(['a', 'c']);
        $options = $field->toData()['options'];

        $this->assertSame([true, false, true], array_column($options, 'disabled'));
        $this->assertSame(['value' => 'a', 'disabled' => 'disabled'], $options[0]['attrs']);
        $this->assertSame(['value' => 'b'], $options[1]['attrs']);
    }

    public static function niceSearchProvider(): array
    {
        return [
            'nice search' => [true, ['data-display' => 'France', 'value' => 'fr']],
            'nice without search' => [false, ['value' => 'fr']],
        ];
    }

    #[DataProvider('niceSearchProvider')]
    public function testNiceSearchExposesGroupedOptionTextAsDisplayData(bool $niceSearch, array $expectedFirstAttrs): void
    {
        $field = new Select('country');
        $field->withNice($niceSearch);
        $field->setOptions([
            (new SelectFieldOptgroup('Europe'))->setOptions([
                new SelectFieldOption('fr', 'France'),
                (new SelectFieldOption('de', 'Germany'))->setSearchable('Deutschland'),
            ]),
        ]);

        $grouped = $field->toData()['options'][0]['options'];

        $this->assertSame($expectedFirstAttrs, $grouped[0]['attrs']);
        // an explicit searchable text is never overwritten by the option text
        $this->assertSame(['data-display' => 'Deutschland', 'value' => 'de'], $grouped[1]['attrs']);
    }

    public static function hasOptionsProvider(): array
    {
        return [
            'no options' => [[], false],
            'only the empty placeholder' => [[''], false],
            'placeholder and a choice' => [['', 'fr'], true],
            'several choices' => [['fr', 'us'], true],
            'a single numeric choice' => [['5'], true],
        ];
    }

    #[DataProvider('hasOptionsProvider')]
    public function testHasOptionsIgnoresALoneEmptyOption(array $values, bool $expected): void
    {
        $field = new Select('choice');
        foreach ($values as $value) {
            $field->addOption(new SelectFieldOption($value, 'Label ' . $value));
        }

        $this->assertSame($expected, $field->hasOptions());
    }

    /**
     * D22-7 (1.2.0): a clone keeps options, selection and widget config — it
     * used to start empty — and owns its option objects.
     */
    public function testACloneKeepsItsOptionsAndConfigAndOwnsThem(): void
    {
        $field = self::countries();
        $field->withMultiple()->withDisabledAtTheEnd()->withNice(true, 'Pick', 'Find')->setSize(3);
        $field->setValue('fr,us');

        $copy = clone $field;

        $this->assertSame($field->toData()['options'], $copy->toData()['options']);
        $this->assertSame('France, United States', $copy->toStatic());
        $this->assertSame('multiple', $copy->toData()['attrs']['multiple']);

        foreach ($copy->options as $k => $option) {
            if (\is_object($option)) {
                $this->assertNotSame($field->options[$k], $option, 'its own option objects');
            }
        }
    }

    private static function yesNo(): Select
    {
        $field = new Select('ok');
        $field->setOptions([new SelectFieldOption('0', 'No'), new SelectFieldOption('1', 'Yes')]);
        return $field;
    }

    public function testZeroIsAValueInASingleSelect(): void
    {
        $field = self::yesNo();
        $field->setValue('0');

        $this->assertFalse($field->isEmpty());
        $this->assertSame('No', $field->toStatic());
        $this->assertSame([true, false], array_column($field->toData()['options'], 'selected'));
    }

    public function testValuesMatchExactlyNotNumerically(): void
    {
        $field = new Select('n');
        $field->setOptions([
            new SelectFieldOption('1', 'One'),
            new SelectFieldOption('01', 'Zero-one'),
            new SelectFieldOption('1.0', 'One-point-zero'),
        ]);
        $field->setValue('1');

        $this->assertSame('One', $field->toStatic());
        $this->assertSame([true, false, false], array_column($field->toData()['options'], 'selected'));
    }

    public function testAnIntegerValueMatchesItsOption(): void
    {
        // a value straight from the database is an int
        $field = self::yesNo();
        $field->setValue(1);

        $this->assertSame('Yes', $field->toStatic());
    }

    public function testAnImmutableSelectKeepsItsSelection(): void
    {
        $field = self::countries();
        $field->setValue('fr');
        $field->withImmutable();
        $field->setValue('us');

        $this->assertSame('fr', $field->getValue());
        $this->assertSame('France', $field->toStatic());
        $this->assertSame([true, false, false], array_column($field->toData()['options'], 'selected'));
    }

    public function testALoneRealOptionOrOptgroupCounts(): void
    {
        $field = new Select('lang');
        $field->setOptions([new SelectFieldOption('fr', 'French')]);
        $this->assertTrue($field->hasOptions(), 'a lone non-numeric option is a real choice');

        $field->setOptions([(new SelectFieldOptgroup('Europe'))->setOptions([new SelectFieldOption('fr', 'French')])]);
        $this->assertTrue($field->hasOptions(), 'a lone optgroup holds choices');

        $field->setOptions([new SelectFieldOption('', '- choose -')]);
        $this->assertFalse($field->hasOptions(), 'a lone placeholder is no choice');
    }

    public function testAreDisabledReachesTheOptionsOfAGroup(): void
    {
        $field = new Select('lang');
        $field->setOptions([
            new SelectFieldOption('en', 'English'),
            (new SelectFieldOptgroup('Europe'))->setOptions([new SelectFieldOption('fr', 'French'), new SelectFieldOption('de', 'German')]),
        ]);

        $field->areDisabled(['fr', 'en', '']);

        $options = $field->toData()['options'];
        $this->assertSame('disabled', $options[0]['attrs']['disabled'] ?? null);
        $this->assertArrayNotHasKey('disabled', $options[1]['attrs'], 'the group itself stays enabled');
        $this->assertSame('disabled', $options[1]['options'][0]['attrs']['disabled'] ?? null);
        $this->assertArrayNotHasKey('disabled', $options[1]['options'][1]['attrs']);
    }

    public function testNiceSearchGivesEveryOptionItsDisplayText(): void
    {
        $field = new Select('lang');
        $field->setOptions([
            new SelectFieldOption('en', 'English'),
            (new SelectFieldOptgroup('Europe'))->setOptions([new SelectFieldOption('fr', 'French')]),
        ]);
        $field->withNice(true);

        $options = $field->toData()['options'];
        $this->assertSame(['data-display' => 'English', 'value' => 'en'], $options[0]['attrs']);
        $this->assertSame(['data-display' => 'French', 'value' => 'fr'], $options[1]['options'][0]['attrs']);
    }

    public function testAMultipleSelectTakesAnInt(): void
    {
        // a value set by code: it used to be a TypeError
        $field = (new Select('ids'))->withMultiple();

        $field->setValue(12);

        $this->assertSame(['12'], $field->selected);
    }
}
