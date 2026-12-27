<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Form\FormData;
use JDZ\Form\FormRow\Boolean;

class BooleanRowTest extends TestCase
{
    public function testToDataBuildsListWithoutExplicitSetList(): void
    {
        $row = new Boolean('published');
        $data = $row->toData();

        $this->assertCount(2, $data['list']);
    }

    public function testRadioUidsAreDistinct(): void
    {
        $row = new Boolean('published');
        $row->toData();
        [$yes, $no] = $row->getList();

        $this->assertNotSame('', $yes->uid);
        $this->assertNotSame($yes->uid, $no->uid);
    }

    public function testYesNoTextsRespectedWithLazyBuild(): void
    {
        $row = new Boolean('published');
        $row->setYesText('Oui');
        $row->setNoText('Non');
        $data = $row->toData();

        $this->assertSame('Oui', $data['list'][0]['label']);
        $this->assertSame('Non', $data['list'][1]['label']);
    }

    public function testExplicitSetListStillWorks(): void
    {
        $row = new Boolean('published');
        $row->setYesText('Oui');
        $row->setNoText('Non');
        $row->setList();
        $data = $row->toData();

        $this->assertCount(2, $data['list']);
        $this->assertSame('Oui', $data['list'][0]['label']);
        $this->assertSame('Non', $data['list'][1]['label']);
    }

    public function testOnFillValuesChecksZero(): void
    {
        $row = new Boolean('published');
        $row->onFillValues(new FormData(['published' => '0']));
        $data = $row->toData();

        $this->assertArrayNotHasKey('checked', $data['list'][0]['attrs']);
        $this->assertSame('checked', $data['list'][1]['attrs']['checked']);
    }

    public function testOnFillValuesChecksOne(): void
    {
        $row = new Boolean('published');
        $row->onFillValues(new FormData(['published' => '1']));
        $data = $row->toData();

        $this->assertSame('checked', $data['list'][0]['attrs']['checked']);
        $this->assertArrayNotHasKey('checked', $data['list'][1]['attrs']);
    }

    public function testZeroValueRendersInValueAttr(): void
    {
        $row = new Boolean('published');
        $data = $row->toData();

        $this->assertSame('1', $data['list'][0]['attrs']['value']);
        $this->assertSame('0', $data['list'][1]['attrs']['value']);
    }

    public function testARequiredBooleanAcceptsNo(): void
    {
        // "0" is the No answer, not a missing one
        $row = new Boolean('ok');
        $row->setLabelText('OK')->withRequired()->withReadonly()->withStatic();
        $data = new FormData(['ok' => '0']);
        $row->onFillValues($data);

        $this->assertTrue($row->validate($data));
        $this->assertSame('No', $row->toData()['staticValue']);
    }

    public function testAnIntZeroFromTheDatabaseChecksNo(): void
    {
        // a TINYINT column read as an int: it used to be a TypeError
        $row = new Boolean('published');

        $row->onFillValues(new FormData(['published' => 0]));

        $this->assertSame(['0'], $row->getCheckedList());
        [$yes, $no] = $row->getList();
        $this->assertFalse($yes->checked);
        $this->assertTrue($no->checked);
    }
}
