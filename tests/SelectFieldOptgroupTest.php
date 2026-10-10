<?php
declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Form\SelectFieldOptgroup;
use JDZ\Form\SelectFieldOption;

class SelectFieldOptgroupTest extends TestCase
{
    public function testToDataIncludesLabelAndOptions(): void
    {
        $group = new SelectFieldOptgroup('Europe');
        $group->setOptions([
            new SelectFieldOption('fr', 'France'),
        ]);

        $data = $group->toData();

        $this->assertSame('Europe', $data['label']);
        $this->assertCount(1, $data['options']);
    }
}
