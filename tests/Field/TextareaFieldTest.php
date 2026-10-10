<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Textarea;
use JDZ\Form\FormData;

class TextareaFieldTest extends TestCase
{
    public function testToDataIncludesContent(): void
    {
        $field = new Textarea('content');
        $field->setValue('Hello World');
        $data = $field->toData();

        $this->assertSame('Hello World', $data['content']);
    }
}
