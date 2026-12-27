<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use JDZ\Form\Exception\RuleException;
use JDZ\Form\Field\Text;
use JDZ\Form\FormData;
use JDZ\Form\Rule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Shared shape of the rule tests: a rule accepts some values (no exception) and
 * rejects others with its own message and error code.
 *
 * A subclass gives the rule and two providers whose rows are
 * [field value, other form data (compared fields)].
 */
abstract class RuleTestCase extends TestCase
{
    abstract protected function rule(): Rule;

    /** @return array<string, array{0: string, 1?: array<string, string>}> */
    abstract public static function accepted(): array;

    /** @return array<string, array{0: string, 1?: array<string, string>}> */
    abstract public static function rejected(): array;

    /**
     * The field under validation, named "value".
     */
    protected function field(string $value): Text
    {
        $field = new Text('value');
        $field->setValue($value);

        return $field;
    }

    protected function check(Rule $rule, string $value, array $other = []): void
    {
        $rule->execute($this->field($value), new FormData(['value' => $value] + $other));
    }

    #[DataProvider('accepted')]
    public function testAccepts(string $value, array $other = []): void
    {
        $this->expectNotToPerformAssertions();

        $this->check($this->rule(), $value, $other);
    }

    #[DataProvider('rejected')]
    public function testRejects(string $value, array $other = []): void
    {
        $rule = $this->rule();

        try {
            $this->check($rule, $value, $other);
            $this->fail(sprintf('%s accepted "%s"', $rule::class, $value));
        } catch (RuleException $e) {
            $this->assertSame($rule->errorCode, $e->errorCode);
            $this->assertSame($rule->message, $e->getMessage());
        }
    }

    public function testCustomMessageReachesTheError(): void
    {
        $row = array_values(static::rejected())[0];
        $rule = $this->rule()->setMessage('Custom message');

        $this->expectException(RuleException::class);
        $this->expectExceptionMessage('Custom message');

        $this->check($rule, $row[0], $row[1] ?? []);
    }
}
