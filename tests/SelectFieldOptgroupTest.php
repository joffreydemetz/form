<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\SelectFieldOptgroup;
use JDZ\Form\SelectFieldOption;

class SelectFieldOptgroupTest extends TestCase
{
    public function testToDataNestsEachOptionDataInOrder(): void
    {
        $group = new SelectFieldOptgroup('Europe');
        $group->setOptions([
            new SelectFieldOption('fr', 'France', true),
            new SelectFieldOption('de', 'Germany', false, true),
        ]);

        $this->assertSame([
            'renderer' => 'optgroup',
            'attrs' => ['label' => 'Europe'],
            'label' => 'Europe',
            'options' => [
                ['renderer' => 'option', 'attrs' => ['value' => 'fr', 'selected' => 'selected'], 'selected' => true, 'disabled' => false, 'text' => 'France'],
                ['renderer' => 'option', 'attrs' => ['value' => 'de', 'disabled' => 'disabled'], 'selected' => false, 'disabled' => true, 'text' => 'Germany'],
            ],
        ], $group->toData());
    }

    public static function attrsProvider(): array
    {
        return [
            'labelled' => [
                static fn() => new SelectFieldOptgroup('Europe'),
                ['label' => 'Europe'],
            ],
            'unlabelled group renders no label attribute' => [
                static fn() => new SelectFieldOptgroup(),
                [],
            ],
            'disabled' => [
                static fn() => new SelectFieldOptgroup('Europe', true),
                ['label' => 'Europe', 'disabled' => 'disabled'],
            ],
            'disabled afterwards' => [
                static fn() => (new SelectFieldOptgroup('Europe'))->withDisabled(),
                ['label' => 'Europe', 'disabled' => 'disabled'],
            ],
            're-enabled afterwards' => [
                static fn() => (new SelectFieldOptgroup('Europe', true))->withDisabled(false),
                ['label' => 'Europe'],
            ],
        ];
    }

    #[DataProvider('attrsProvider')]
    public function testToDataRendersGroupAttributes(\Closure $build, array $expectedAttrs): void
    {
        $data = $build()->toData();

        $this->assertSame($expectedAttrs, $data['attrs']);
        $this->assertSame([], $data['options']);
    }

    public function testACloneHasItsOwnOptions(): void
    {
        $option = new SelectFieldOption('fr', 'France');
        $group = (new SelectFieldOptgroup('Europe'))->setOptions([$option]);

        $copy = clone $group;

        $this->assertNotSame($option, $copy->options[0]);
        $this->assertEquals($option, $copy->options[0]);
    }

    public function testACloneOfASelectHasItsOwnGroupedOptions(): void
    {
        $option = new SelectFieldOption('fr', 'France');
        $select = new \JDZ\Form\Field\Select('country');
        $select->setOptions([(new SelectFieldOptgroup('Europe'))->setOptions([$option])]);

        $copy = clone $select;

        $this->assertNotSame($option, $copy->options[0]->options[0]);
    }
}
