<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Textarea;
use JDZ\Form\FormData;

class TextareaFieldTest extends TestCase
{
    public function testToDataRendersContentAndAllSizingAttributes(): void
    {
        $field = new Textarea('message');
        $field->setUid('message-id');
        $field->setPlaceholder('Your message')->setRows(6)->setCols(40)->setMaxlength(2000);
        $field->setValue("First line\nSecond line");

        $this->assertSame([
            'renderer' => 'textarea',
            'attrs' => [
                'id' => 'message-id',
                'name' => 'message',
                'placeholder' => 'Your message',
                'cols' => 40,
                'rows' => 6,
                'maxlength' => 2000,
            ],
            'name' => 'message',
            'value' => "First line\nSecond line",
            'content' => "First line\nSecond line",
        ], $field->toData());
    }

    public static function attrsProvider(): array
    {
        return [
            'nothing set' => [
                static fn(Textarea $f) => $f,
                [],
            ],
            'placeholder' => [
                static fn(Textarea $f) => $f->setPlaceholder('Say hello'),
                ['placeholder' => 'Say hello'],
            ],
            'rows and cols always render cols first' => [
                static fn(Textarea $f) => $f->setRows(3)->setCols(80),
                ['cols' => 80, 'rows' => 3],
            ],
            'maxlength' => [
                static fn(Textarea $f) => $f->setMaxlength(500),
                ['maxlength' => 500],
            ],
            'zero sizes are omitted' => [
                static fn(Textarea $f) => $f->setRows(0)->setCols(0)->setMaxlength(0),
                [],
            ],
            'negative sizes are omitted' => [
                static fn(Textarea $f) => $f->setRows(-1)->setCols(-1)->setMaxlength(-1),
                [],
            ],
        ];
    }

    #[DataProvider('attrsProvider')]
    public function testToDataRendersOnlyTheConfiguredAttributes(\Closure $configure, array $expectedExtraAttrs): void
    {
        $field = new Textarea('message');
        $field->setUid('message-id');
        $configure($field);

        $this->assertSame(['id' => 'message-id', 'name' => 'message'] + $expectedExtraAttrs, $field->toData()['attrs']);
    }

    public static function contentProvider(): array
    {
        return [
            'posted value' => [['message' => "Hello\nWorld"], "Hello\nWorld"],
            'not posted: the default' => [['other' => 'x'], 'Default text'],
        ];
    }

    #[DataProvider('contentProvider')]
    public function testContentIsTheFilledValue(array $posted, string $expectedContent): void
    {
        $field = new Textarea('message');
        $field->setDefault('Default text');

        $field->onFillValues(new FormData($posted));

        $this->assertSame($expectedContent, $field->toData()['content']);
    }

    public static function staticProvider(): array
    {
        return [
            'value wins over placeholder' => ['Hello', 'Type here', 'Hello'],
            'multiline value' => ["Line 1\nLine 2", 'Type here', "Line 1\nLine 2"],
            'empty value falls back to the placeholder' => ['', 'Type here', 'Type here'],
            'unset value falls back to the placeholder' => [null, 'Type here', 'Type here'],
            'empty value without placeholder' => ['', '', ''],
            'unset value without placeholder' => [null, '', ''],
            '"0" is a value, not empty' => ['0', 'Type here', '0'],
        ];
    }

    #[DataProvider('staticProvider')]
    public function testToStatic(?string $value, string $placeholder, string $expected): void
    {
        $field = new Textarea('message');
        $field->setPlaceholder($placeholder);
        $field->setValue($value);

        $this->assertSame($expected, $field->toStatic());
    }

    public function testDisabledTextareaRendersItsStaticText(): void
    {
        $field = new Textarea('message');
        $field->setPlaceholder('Nothing written yet')->withDisabled();

        $data = $field->toData();

        $this->assertSame('true', $data['attrs']['disabled']);
        $this->assertTrue($data['static']);
        $this->assertSame('Nothing written yet', $data['staticValue']);
    }

    /**
     * D22-7 (1.2.0): a clone keeps placeholder and sizing — it used to drop them.
     */
    public function testACloneKeepsPlaceholderAndSizing(): void
    {
        $field = new Textarea('message');
        $field->setUid('message-id');
        $field->setPlaceholder('Your message')->setRows(6)->setCols(40)->setMaxlength(2000);

        $copy = clone $field;
        $copy->setUid('copy-id');

        $this->assertSame(
            ['id' => 'copy-id', 'name' => 'message', 'placeholder' => 'Your message', 'cols' => 40, 'rows' => 6, 'maxlength' => 2000],
            $copy->toData()['attrs'],
        );
    }
}
