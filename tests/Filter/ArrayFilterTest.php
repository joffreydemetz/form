<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Filter;

use JDZ\Form\Field\Text;
use JDZ\Form\Filter\ArrayFilter;
use JDZ\Form\FormData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ArrayFilterTest extends TestCase
{
    public static function values(): array
    {
        return [
            'an array (checkbox values)'      => [['a', 'b'], ['a', 'b']],
            'a comma-separated string'        => ['a,b,c', ['a', 'b', 'c']],
            'one value'                       => ['a', ['a']],
            'members are trimmed'             => [['  a ', "b\n"], ['a', 'b']],
            'members lose their tags'         => [['<b>bold</b>', '<script>x</script>y'], ['bold', 'y']],
            'empty members are dropped'       => [',a,,b,', ['a', 'b']],
            'zero is a value'                 => [['0', '1'], ['0', '1']],
            'an empty string is no value'     => ['', []],
            'null is no value'                => [null, []],
        ];
    }

    #[DataProvider('values')]
    public function testCleansTheWholeValueIntoAList(mixed $posted, array $expected): void
    {
        $field = new Text('tags');
        $data = new FormData(['tags' => $posted]);

        (new ArrayFilter())->execute($field, $data);

        $this->assertSame($expected, $data->get('tags'));
        $this->assertSame($expected, $field->getValue());
    }
}
