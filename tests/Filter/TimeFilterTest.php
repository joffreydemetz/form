<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Filter;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Filter\TimeFilter;
use JDZ\Form\Field\Text;
use JDZ\Form\FormData;

class TimeFilterTest extends TestCase
{
    private TimeFilter $filter;

    protected function setUp(): void
    {
        $this->filter = new TimeFilter();
    }

    public function testValidTime(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '14:30']);

        $this->filter->execute($field, $data);

        $this->assertSame('14:30', $data->get('test'));
    }

    public function testHoursOutOfRangeAreNoTime(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '25:30']);

        $this->filter->execute($field, $data);

        // D20: no time is NULL, it used to become 00:30
        $this->assertNull($data->get('test'));
    }

    public function testMinutesOutOfRangeAreNoTime(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '14:70']);

        $this->filter->execute($field, $data);

        $this->assertNull($data->get('test'));
    }

    public function testAnEmptyTimeIsNull(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '']);

        $this->filter->execute($field, $data);

        $this->assertNull($data->get('test'));
    }

    public function testMidnightTime(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '00:00']);

        $this->filter->execute($field, $data);

        $this->assertSame('00:00', $data->get('test'));
    }

    public function testMaxValidTime(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '23:59']);

        $this->filter->execute($field, $data);

        $this->assertSame('23:59', $data->get('test'));
    }

    public function testTrimsAFormFeedOnEveryPhpVersion(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => "\f14:30\f"]);

        $this->filter->execute($field, $data);

        $this->assertSame('14:30', $data->get('test'));
    }
}
