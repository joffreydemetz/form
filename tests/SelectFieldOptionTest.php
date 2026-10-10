<?php
declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Form\SelectFieldOption;

class SelectFieldOptionTest extends TestCase
{
    public function testToDataIncludesProperties(): void
    {
        $option = new SelectFieldOption('fr', 'France', true, false);
        $data = $option->toData();

        $this->assertSame('France', $data['text']);
        $this->assertTrue($data['selected']);
        $this->assertFalse($data['disabled']);
    }
}
