<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Rule;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Rule\CallbackRule;
use JDZ\Form\Field\Text;
use JDZ\Form\FormData;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\FormError;

class CallbackRuleTest extends TestCase
{
    public function testTheCallbackReceivesFieldDataMessageAndCode(): void
    {
        $received = [];
        $rule = new CallbackRule('Custom validation failed');
        $rule->setCallback(function (...$args) use (&$received) {
            $received = $args;
        });

        $field = new Text('test');
        $field->setValue('hello');
        $data = new FormData(['test' => 'hello']);

        $rule->execute($field, $data);

        $this->assertSame([$field, $data, 'Custom validation failed', FormError::CALLBACK_FAILED], $received);
    }

    public function testTheCallbackRejectsByThrowing(): void
    {
        $rule = new CallbackRule();
        $rule->setCallback(function ($field, $data, string $message, ?FormError $code) {
            if ('ok' !== $data->get($field->getName())) {
                throw new InvalidException($message, $code);
            }
        });

        $field = new Text('test');
        $field->setValue('nope');

        $this->expectException(InvalidException::class);
        $this->expectExceptionMessage('Condition failed');

        $rule->execute($field, new FormData(['test' => 'nope']));
    }
}
