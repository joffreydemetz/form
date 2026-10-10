<?php
declare(strict_types=1);

namespace JDZ\Form\Tests\Field;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Field\Month;

class MonthFieldTest extends TestCase
{
    public function testAStoredDateIsRenderedAsAMonth(): void
    {
        $field = new Month('period');
        $field->setMin('2024-01-01');
        $field->setMax('2024-12-31');
        $field->setValue('2024-06-15');

        $attrs = $field->toData()['attrs'];

        $this->assertSame('month', $attrs['type']);
        $this->assertSame('2024-06', $attrs['value']);
        $this->assertSame('2024-01', $attrs['min']);
        $this->assertSame('2024-12', $attrs['max']);
    }

    public function testToStaticShowsTheMonth(): void
    {
        $field = new Month('period');
        $field->setValue('2024-06-15');

        $this->assertSame('06/2024', $field->toStatic());
    }

    public function testAZeroDateHasNothingToShow(): void
    {
        $field = new Month('period');
        $field->setValue('0000-00-00');

        $this->assertSame('', $field->toStatic());
    }
}
