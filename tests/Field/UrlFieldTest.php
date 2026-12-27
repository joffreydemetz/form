<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Url;

class UrlFieldTest extends TestCase
{
    public function testItRendersAsAUrlInputWithAnHttpsHint(): void
    {
        $field = new Url('website');
        $field->init();

        $attrs = $field->toData()['attrs'];

        $this->assertSame('url', $attrs['type']);
        $this->assertSame('https://', $attrs['placeholder']);
        $this->assertSame('url', $attrs['autocomplete']);
    }
}
