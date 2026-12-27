<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Contract\FormFieldsetInterface;
use JDZ\Form\Contract\FormRowInterface;
use JDZ\Form\Field\Text;
use JDZ\Form\FormFieldset;
use JDZ\Form\FormRow;

/**
 * Methods called through an interface type exist on the interface.
 */
class ContractTest extends TestCase
{
    public function testTheFieldsetInterfaceMovesARowAfterOrBeforeAnother(): void
    {
        $interface = new \ReflectionClass(FormFieldsetInterface::class);

        $this->assertTrue($interface->hasMethod('setFormRowPositionAfter'));
        $this->assertTrue($interface->hasMethod('setFormRowPositionBefore'));
    }

    public function testTheRowInterfaceSetsTheValueOfItsField(): void
    {
        $this->assertTrue((new \ReflectionClass(FormRowInterface::class))->hasMethod('setValue'));

        $row = new FormRow('name');
        $row->setField(new Text('name'));

        $this->assertInstanceOf(FormRowInterface::class, $row);
        $this->assertSame('Ada', $row->setValue('Ada')->getField()->getValue());
    }
}
