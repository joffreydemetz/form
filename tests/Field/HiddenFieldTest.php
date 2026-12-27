<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Hidden;
use JDZ\Form\FormData;

class HiddenFieldTest extends TestCase
{
    public function testToDataIncludesHiddenFlag(): void
    {
        $field = new Hidden('id');
        $field->setValue('42');
        $data = $field->toData();
        $this->assertTrue($data['hidden']);
    }
}
