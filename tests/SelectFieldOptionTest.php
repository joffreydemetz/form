<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\SelectFieldOption;

class SelectFieldOptionTest extends TestCase
{
    private static function shape(array $attrs, bool $selected, bool $disabled, string $text): array
    {
        return [
            'renderer' => 'option',
            'attrs' => $attrs,
            'selected' => $selected,
            'disabled' => $disabled,
            'text' => $text,
        ];
    }

    public static function renderProvider(): array
    {
        return [
            'empty placeholder option keeps an empty value attribute' => [
                static fn() => new SelectFieldOption(),
                self::shape(['value' => ''], false, false, ''),
            ],
            'plain option' => [
                static fn() => new SelectFieldOption('fr', 'France'),
                self::shape(['value' => 'fr'], false, false, 'France'),
            ],
            'selected' => [
                static fn() => new SelectFieldOption('fr', 'France', true),
                self::shape(['value' => 'fr', 'selected' => 'selected'], true, false, 'France'),
            ],
            'disabled' => [
                static fn() => new SelectFieldOption('fr', 'France', false, true),
                self::shape(['value' => 'fr', 'disabled' => 'disabled'], false, true, 'France'),
            ],
            'selected and disabled' => [
                static fn() => new SelectFieldOption('fr', 'France', true, true),
                self::shape(['value' => 'fr', 'selected' => 'selected', 'disabled' => 'disabled'], true, true, 'France'),
            ],
            'selected and disabled afterwards' => [
                static fn() => (new SelectFieldOption('fr', 'France'))->withSelected()->withDisabled(),
                self::shape(['value' => 'fr', 'selected' => 'selected', 'disabled' => 'disabled'], true, true, 'France'),
            ],
            'deselected and re-enabled afterwards' => [
                static fn() => (new SelectFieldOption('fr', 'France', true, true))->withSelected(false)->withDisabled(false),
                self::shape(['value' => 'fr'], false, false, 'France'),
            ],
            'searchable text rendered as display data before the value' => [
                static fn() => (new SelectFieldOption('fr', 'France'))->setSearchable('France (FR)'),
                self::shape(['data-display' => 'France (FR)', 'value' => 'fr'], false, false, 'France'),
            ],
            'empty searchable text is not rendered' => [
                static fn() => (new SelectFieldOption('fr', 'France'))->setSearchable(''),
                self::shape(['value' => 'fr'], false, false, 'France'),
            ],
        ];
    }

    #[DataProvider('renderProvider')]
    public function testToDataRendersExactShape(\Closure $build, array $expected): void
    {
        $this->assertSame($expected, $build()->toData());
    }

    public function testClearingTheSearchableTextDropsItsDisplayAttribute(): void
    {
        $option = new SelectFieldOption('fr', 'France');
        $option->setSearchable('Fr');
        $option->toData();

        $option->setSearchable('');

        $this->assertSame(['value' => 'fr'], $option->toData()['attrs']);
    }
}
