<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Tel;
use JDZ\Form\FormData;
use PHPUnit\Framework\Attributes\DataProvider;

class TelFieldTest extends TestCase
{
    public function testValidatesPhoneNumber(): void
    {
        $field = new Tel('phone');
        $field->setValue('0123456789');
        $data = new FormData(['phone' => '0123456789']);

        $result = $field->validate($data);
        $this->assertTrue($result);
    }

    public static function numbers(): array
    {
        return [
            'national'          => ['0123456789', true],
            'dotted'            => ['06.12.34.56.78', true],
            'international'     => ['+33612345678', true],
            'brackets, dashes'  => ['(01)23-45-67', true],
            'too short'         => ['123', false],
            'letters'           => ['abcdefgh', false],
        ];
    }

    #[DataProvider('numbers')]
    public function testValidatesTheFormatsTheFilterKeeps(string $number, bool $valid): void
    {
        $field = new Tel('phone');
        $field->setValue($number);

        $this->assertSame($valid, $field->validate(new FormData(['phone' => $number])));
    }
}
