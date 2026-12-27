<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Form\Filter;
use JDZ\Form\Field\Text;
use JDZ\Form\FormData;

class RawFilterTest extends TestCase
{
    public function testTrimsAString(): void
    {
        $data = new FormData(['test' => " \t hello \f\n"]);

        (new Filter())->execute(new Text('test'), $data);

        $this->assertSame('hello', $data->get('test'));
    }

    public function testTrimsEveryStringOfANestedArray(): void
    {
        $data = new FormData(['test' => [' a ', ['b ', "\fc"]]]);

        (new Filter())->execute(new Text('test'), $data);

        $this->assertSame(['a', ['b', 'c']], $data->get('test'));
    }

    public static function nonStringScalars(): array
    {
        return [
            'int' => [42],
            'float' => [1.5],
            'true' => [true],
        ];
    }

    /**
     * A value set by code (a database row with native ints) is no TypeError:
     * only strings are trimmed, other scalars are kept as they are.
     */
    #[DataProvider('nonStringScalars')]
    public function testKeepsANonStringScalar(int|float|bool $value): void
    {
        $data = new FormData(['test' => $value, 'list' => [$value]]);

        (new Filter())->execute(new Text('test'), $data);
        (new Filter())->execute(new Text('list'), $data);

        $this->assertSame($value, $data->get('test'));
        $this->assertSame([$value], $data->get('list'));
    }
}
