<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Image;

class ImageFieldTest extends TestCase
{
    private function attrs(Image $field): array
    {
        return $field->toData()['attrs'] ?? [];
    }

    public function testTypeIsText(): void
    {
        $field = new Image('mediafile');
        $this->assertSame('text', $field->type);
    }

    public function testNoLengthCapOnAMachineWrittenValue(): void
    {
        $attrs = $this->attrs(new Image('gallery'));
        $this->assertArrayNotHasKey('maxlength', $attrs);
    }

    public function testMarkedForThePicker(): void
    {
        $attrs = $this->attrs(new Image('mediafile'));
        $this->assertSame('true', $attrs['data-media-selector'] ?? null);
    }

    public function testNoOptionalAttributeByDefault(): void
    {
        $attrs = $this->attrs(new Image('mediafile'));

        foreach (['data-media-folder', 'data-media-max-selection', 'data-media-multiple', 'data-media-ordering', 'data-media-trigger-text'] as $attr) {
            $this->assertArrayNotHasKey($attr, $attrs);
        }
    }

    public function testMediaFolderJailsThePicker(): void
    {
        $attrs = $this->attrs((new Image('mediafile'))->setMediaFolder('tableaux'));
        $this->assertSame('tableaux', $attrs['data-media-folder'] ?? null);
    }

    public function testMultipleSelectionWithCapAndOrdering(): void
    {
        $field = (new Image('gallery'))
            ->withMultipleSelection()
            ->setMaxSelection(4)
            ->withSelectionOrdering();
        $attrs = $this->attrs($field);

        $this->assertSame('true', $attrs['data-media-multiple'] ?? null);
        $this->assertSame('4', $attrs['data-media-max-selection'] ?? null);
        $this->assertSame('true', $attrs['data-media-ordering'] ?? null);
    }

    public function testZeroMaxSelectionIsUncapped(): void
    {
        $attrs = $this->attrs((new Image('gallery'))->setMaxSelection(0));
        $this->assertArrayNotHasKey('data-media-max-selection', $attrs);
    }

    public function testTriggerTextOverride(): void
    {
        $attrs = $this->attrs((new Image('mediafile'))->setTriggerText('Choisir une photo'));
        $this->assertSame('Choisir une photo', $attrs['data-media-trigger-text'] ?? null);
    }

    public function testBuildersAreFluent(): void
    {
        $field = new Image('mediafile');
        $this->assertSame($field, $field->setMediaFolder('blog'));
        $this->assertSame($field, $field->withMultipleSelection());
        $this->assertSame($field, $field->setMaxSelection(2));
        $this->assertSame($field, $field->withSelectionOrdering());
        $this->assertSame($field, $field->setTriggerText('x'));
    }

    public function testTheValueIsThePostedLibraryPath(): void
    {
        $field = new Image('mediafile');
        $field->setValue('tableaux/jour-de-pluie.jpg');
        $attrs = $this->attrs($field);

        $this->assertSame('tableaux/jour-de-pluie.jpg', $attrs['value'] ?? null);
        $this->assertSame('mediafile', $attrs['name'] ?? null);
    }

    public function testReadonlyRendersAPlainInput(): void
    {
        $field = new Image('mediafile');
        $field->withReadonly();
        $attrs = $this->attrs($field);

        $this->assertArrayNotHasKey('data-media-selector', $attrs);
        $this->assertSame('true', $attrs['readonly'] ?? null);
    }

    public function testDisabledRendersAPlainInput(): void
    {
        $field = new Image('mediafile');
        $field->withDisabled();

        $this->assertArrayNotHasKey('data-media-selector', $this->attrs($field));
    }
}
