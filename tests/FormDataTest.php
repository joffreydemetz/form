<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Form\FormData;

class FormDataTest extends TestCase
{
    public function testConstructWithData(): void
    {
        $data = new FormData(['name' => 'John', 'age' => 30]);

        $this->assertSame('John', $data->get('name'));
        $this->assertSame(30, $data->get('age'));
    }

    public function testGetPropertiesAsObject(): void
    {
        $data = new FormData(['name' => 'John']);
        $props = $data->getProperties(true);

        $this->assertIsObject($props);
        $this->assertSame('John', $props->name);
    }

    public function testGetPropertiesAsArray(): void
    {
        $data = new FormData(['name' => 'John']);
        $props = $data->getProperties(false);

        $this->assertIsArray($props);
        $this->assertSame('John', $props['name']);
    }
}
