<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use JDZ\Form\Field\Text;
use JDZ\Form\Field\Textarea;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D18 (2026-10-10): one escape. A field hands its values over raw through
 * toData(); the renderer escapes them, once. InputField used to escape the
 * value itself, and the renderer escaped it again ("Tom &amp;amp; Jerry").
 */
class RawValuesTest extends TestCase
{
    public static function values(): array
    {
        return [
            'an ampersand' => ['Tom & Jerry'],
            'angle brackets' => ['a < b > c'],
            'a closing tag' => ['</textarea><script>alert(1)</script>'],
            'double quotes' => ['le "meilleur" choix'],
            'single quotes' => ["l'été"],
            'an entity already' => ['Tom &amp; Jerry'],
        ];
    }

    #[DataProvider('values')]
    public function testAnInputHandsItsValueOverRaw(string $value): void
    {
        $field = (new Text('name'))->setValue($value);

        $this->assertSame($value, $field->toData()['attrs']['value']);
        $this->assertSame($value, $field->toData()['value']);
    }

    #[DataProvider('values')]
    public function testATextareaHandsItsContentOverRaw(string $value): void
    {
        $field = (new Textarea('body'))->setValue($value);

        $this->assertSame($value, $field->toData()['content']);
    }

    #[DataProvider('values')]
    public function testAPlaceholderIsHandedOverRaw(string $value): void
    {
        $input = (new Text('name'))->setPlaceholder($value);
        $textarea = (new Textarea('body'))->setPlaceholder($value);

        $this->assertSame($value, $input->toData()['attrs']['placeholder']);
        $this->assertSame($value, $textarea->toData()['attrs']['placeholder']);
    }

    public function testAPatternIsHandedOverRaw(): void
    {
        $field = (new Text('code'))->setPattern('[A-Z]{2}&[0-9]+');

        $this->assertSame('[A-Z]{2}&[0-9]+', $field->toData()['attrs']['pattern']);
    }
}
