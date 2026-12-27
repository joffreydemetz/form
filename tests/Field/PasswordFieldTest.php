<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Password;
use JDZ\Form\FormData;
use PHPUnit\Framework\Attributes\DataProvider;

class PasswordFieldTest extends TestCase
{
    public function testValidatesStrongPassword(): void
    {
        $field = new Password('password');
        $field->setPw(['min' => 8, 'max' => 20, 'upper' => 1, 'lower' => 1, 'digit' => 1, 'special' => 1]);
        $field->setValue('Str0ng!Pass');
        $data = new FormData(['password' => 'Str0ng!Pass']);

        $result = $field->validate($data);
        $this->assertTrue($result);
    }

    public function testRejectsWeakPassword(): void
    {
        $field = new Password('password');
        $field->setPw(['min' => 8, 'max' => 20, 'upper' => 1, 'lower' => 1, 'digit' => 1, 'special' => 1]);
        $field->setValue('weak');
        $data = new FormData(['password' => 'weak']);

        $result = $field->validate($data);
        $this->assertFalse($result);
    }

    public function testWithoutAPolicyAnyPasswordPasses(): void
    {
        // a login form: the password a user already has is not judged by a policy
        $field = new Password('password');
        $field->setValue('a');

        $this->assertTrue($field->validate(new FormData(['password' => 'a'])));
        $this->assertArrayNotHasKey('password', $field->rules);
    }

    public static function policyBreaches(): array
    {
        return [
            'no uppercase'   => ['str0ng!pass'],
            'no lowercase'   => ['STR0NG!PASS'],
            'no digit'       => ['Strong!Pass'],
            'no special'     => ['Str0ngPass1'],
            'too short'      => ['St0!ng'],
            'too long'       => ['Str0ng!Pass-Str0ng!Pass'],
            'a space'        => ['Str0ng! Pass'],
        ];
    }

    #[DataProvider('policyBreaches')]
    public function testTheDefaultPolicyRejects(string $password): void
    {
        $field = new Password('password');
        $field->setPw([]);
        $field->setValue($password);

        $this->assertFalse($field->validate(new FormData(['password' => $password])));
    }
}
