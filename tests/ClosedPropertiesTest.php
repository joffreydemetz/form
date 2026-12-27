<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use JDZ\Form\Contract\MaxlengthInterface;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\Field\Select;
use JDZ\Form\Field\Text;
use JDZ\Form\Field\Textarea;
use JDZ\Form\Field\Time;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\FormFieldset;
use JDZ\Form\FormRow;
use JDZ\Form\FormValidationError;
use JDZ\Form\Rule\CallbackRule;
use JDZ\Form\Rule\GtRule;
use JDZ\Form\Rule\MaxlengthRule;
use JDZ\Form\Rule\PatternRule;
use JDZ\Form\SelectFieldOption;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * 2.0.0: the public properties are read-only from outside, and what was read
 * through FieldInterface has an accessor.
 */
final class ClosedPropertiesTest extends TestCase
{
    /** @return iterable<string, array{object, string, mixed}> */
    public static function properties(): iterable
    {
        yield 'field' => [new Text('x'), 'required', true];
        yield 'field value' => [new Text('x'), 'value', 'a'];
        yield 'input' => [new Text('x'), 'maxlength', 3];
        yield 'select' => [new Select('x'), 'multiple', true];
        yield 'option' => [new SelectFieldOption('1', 'One'), 'selected', true];
        yield 'rule' => [new PatternRule(), 'pattern', 'a'];
        yield 'error' => [new FormValidationError(FormError::CUSTOM, 'a'), 'message', 'b'];
        yield 'exception' => [new InvalidException('a'), 'errorCode', FormError::CUSTOM];
    }

    #[DataProvider('properties')]
    public function testAPropertyIsReadButNotWritten(object $object, string $property, mixed $value): void
    {
        $before = $object->{$property};

        try {
            $object->{$property} = $value;
            $this->fail($property . ' was written');
        } catch (\Error $e) {
            $this->assertStringContainsString('Cannot modify', $e->getMessage());
        }

        $this->assertSame($before, $object->{$property});
    }

    public function testTheAccessorsOfAField(): void
    {
        $field = new Text('x');
        $this->assertSame([false, false, false, []], [$field->isRequired(), $field->isDisabled(), $field->hasArrayName(), $field->getErrors()]);

        $field->withRequired();
        $this->assertFalse($field->validate(new FormData(['x' => ''])));
        $this->assertSame(FormError::REQUIRED, $field->getErrors()[0]->code);

        $field->withDisabled()->withArrayName();
        $this->assertSame([true, true, true], [$field->isRequired(), $field->isDisabled(), $field->hasArrayName()]);
    }

    public function testTheMaxlengthIsReadThroughItsInterface(): void
    {
        foreach ([new Text('x'), new Textarea('x')] as $field) {
            $this->assertInstanceOf(MaxlengthInterface::class, $field);
            $this->assertSame(3, $field->setMaxlength(3)->getMaxlength());
        }

        // a field without one is left alone
        $select = (new Select('x'))->addOption(new SelectFieldOption('abcd', 'A'))->setValue('abcd');
        $data = new FormData(['x' => 'abcd']);
        (new MaxlengthRule())->execute($select, $data);
        $this->assertSame('abcd', $data->get('x'));
    }

    public function testTheSettersThatWereMissing(): void
    {
        $this->assertSame('my-id', (new Text('x'))->setUid('my-id')->toData()['attrs']['id']);

        $attrs = (new Time('x'))->setMin('9:00')->setMax('18:30')->toData()['attrs'];
        $this->assertSame(['09:00', '18:30'], [$attrs['min'], $attrs['max']]);

        // two rules of one kind on a field
        $field = (new Text('x'))
            ->addRule((new PatternRule('no letter'))->setPattern('[a-z]'))
            ->addRule((new PatternRule('no digit'))->setPattern('[0-9]')->setName('digit'))
            ->setValue('!');
        $this->assertFalse($field->validate(new FormData(['x' => '!'])));
        $this->assertSame(['no letter', 'no digit'], array_map('strval', $field->getErrors()));
    }

    public function testACallbackCanBeAnyCallable(): void
    {
        $rule = (new CallbackRule())->setCallback([self::class, 'refuse']);

        $this->expectException(InvalidException::class);
        $this->expectExceptionMessage('Condition failed');
        $rule->execute(new Text('x'), new FormData());
    }

    public static function refuse(mixed $field, mixed $data, string $message): never
    {
        throw new InvalidException($message);
    }

    public function testARuleWithoutItsOtherFieldSaysSo(): void
    {
        $field = (new Text('x'))->setValue('1');

        $this->expectException(\Error::class);
        $this->expectExceptionMessage('$compareTo');
        (new GtRule())->execute($field, new FormData(['x' => '1']));
    }

    public function testRowsWithANumberForAName(): void
    {
        $fieldset = new FormFieldset('main');
        foreach (['12', 'a', '7'] as $name) {
            $fieldset->addFormRow((new FormRow($name))->setField(new Text($name)));
        }

        $fieldset->setFormRowPositionAfter('12', 'a');
        $this->assertSame(['a', '12', '7'], array_map('strval', array_keys($fieldset->toData()['fields'])));

        $fieldset->setFormRowPosition('7', 'first');
        $this->assertSame(['7', 'a', '12'], array_map('strval', array_keys($fieldset->toData()['fields'])));
    }
}
