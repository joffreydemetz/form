<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\File;
use JDZ\Form\Field\Select;
use JDZ\Form\Field\Text;
use JDZ\Form\Field\Textarea;

class FieldIdTest extends TestCase
{
    public function testEveryFieldTypeGetsAnId(): void
    {
        foreach ([new Text('title'), new Textarea('content'), new Select('cat'), new File('mediafile')] as $field) {
            $data = $field->toData();
            $this->assertArrayHasKey('id', $data['attrs'], get_class($field));
            $this->assertNotSame('', $data['attrs']['id'], get_class($field));
        }
    }

    public function testSameNamedFieldsGetDistinctIds(): void
    {
        $a = (new Text('search'))->toData();
        $b = (new Text('search'))->toData();

        $this->assertNotSame($a['attrs']['id'], $b['attrs']['id']);
    }

    public function testExplicitUidWins(): void
    {
        $field = new Text('title');
        $field->setUid('my-custom-id');

        $this->assertSame('my-custom-id', $field->toData()['attrs']['id']);
    }

    public function testIdIsStableAcrossRenders(): void
    {
        $field = new Text('title');

        $this->assertSame($field->toData()['attrs']['id'], $field->toData()['attrs']['id']);
    }
}
