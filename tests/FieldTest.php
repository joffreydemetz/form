<?php

declare(strict_types=1);

namespace JDZ\Form\Tests;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use JDZ\Form\Exception\InvalidException;
use JDZ\Form\Field\Email;
use JDZ\Form\Field\Text;
use JDZ\Form\Filter\ArrayFilter;
use JDZ\Form\Filter\StringFilter;
use JDZ\Form\FormData;
use JDZ\Form\FormError;
use JDZ\Form\Rule\CallbackRule;
use JDZ\Form\Rule\RequiredRule;

/**
 * Behaviour of the abstract Field and InputField, driven through Text.
 */
class FieldTest extends TestCase
{
    private static function failingRule(string $message, string $name = 'condition', ?FormError $thrown = null): CallbackRule
    {
        $rule = new CallbackRule($message);
        $rule->setName($name);
        $rule->setCallback(function () use ($message, $thrown) {
            throw new InvalidException($message, $thrown);
        });
        return $rule;
    }

    private static function messages(Text|Email $field): array
    {
        return array_map(fn($error) => $error->message, $field->errors);
    }

    public function testAddingASecondRuleWithTheSameNameThrows(): void
    {
        $field = new Text('name');
        $field->addRule(self::failingRule('first'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Rule already set for condition');

        $field->addRule(self::failingRule('second'));
    }

    public function testReplacingARuleRunsTheNewOneOnly(): void
    {
        $field = new Text('name');
        $field->addRule(self::failingRule('first'));
        $field->addRule(self::failingRule('second'), true);
        $field->setValue('Jane');

        $this->assertFalse($field->validate(new FormData(['name' => 'Jane'])));
        $this->assertSame(['second'], self::messages($field));
    }

    public function testARemovedRuleNoLongerRuns(): void
    {
        $field = new Text('name');
        $field->addRule(self::failingRule('always fails', 'blocker'));
        $field->addRule(self::failingRule('also fails', 'other'));
        $field->removeRule('blocker');
        $field->setValue('Jane');

        $this->assertFalse($field->validate(new FormData(['name' => 'Jane'])));
        $this->assertSame(['also fails'], self::messages($field));
    }

    public function testNoRulesDropsTheRulesButNotTheRequiredCheck(): void
    {
        $field = new Text('name');
        $field->withRequired();
        $field->addRule(self::failingRule('always fails'));
        $field->noRules();
        $field->setValue('');

        $this->assertFalse($field->validate(new FormData(['name' => ''])));
        $this->assertSame(['This field is required'], self::messages($field));
    }

    public function testSetRulesReplacesTheWholeRuleSet(): void
    {
        $field = new Text('name');
        $field->addRule(self::failingRule('old rule', 'old'));
        $field->setRules(['new' => self::failingRule('new rule', 'new')]);
        $field->setValue('Jane');

        $this->assertFalse($field->validate(new FormData(['name' => 'Jane'])));
        $this->assertSame(['new rule'], self::messages($field));
    }

    public function testAnExplicitRequiredRuleIsNotDoubledByTheRequiredFlag(): void
    {
        $field = new Text('name');
        $field->withRequired();
        $field->addRule(new RequiredRule('Fill in your name'));
        $field->setValue('');

        $this->assertFalse($field->validate(new FormData(['name' => ''])));
        $this->assertSame(['Fill in your name'], self::messages($field));
        $this->assertSame(FormError::REQUIRED, $field->errors[0]->code);
    }

    public static function errorCodeSources(): array
    {
        return [
            'the exception code wins'     => [FormError::INVALID_NUMBER, FormError::CALLBACK_FAILED, FormError::INVALID_NUMBER],
            'else the rule code'          => [null, FormError::CALLBACK_FAILED, FormError::CALLBACK_FAILED],
            'else a custom error'         => [null, null, FormError::CUSTOM],
        ];
    }

    #[DataProvider('errorCodeSources')]
    public function testTheErrorCodeOfAFailedRule(?FormError $thrown, ?FormError $ruleCode, FormError $expected): void
    {
        $rule = self::failingRule('nope', 'condition', $thrown);
        $rule->setErrorCode($ruleCode);

        $field = new Text('name');
        $field->addRule($rule);
        $field->setValue('Jane');

        $this->assertFalse($field->validate(new FormData(['name' => 'Jane'])));
        $this->assertCount(1, $field->errors);
        $this->assertSame($expected, $field->errors[0]->code);
        $this->assertSame('nope', $field->errors[0]->message);
    }

    public function testADisabledFieldPassesValidationAndIsErasedFromTheData(): void
    {
        $field = new Text('name');
        $field->withRequired()->withDisabled();
        $field->addRule(self::failingRule('always fails'));
        $field->setValue('');
        $data = new FormData(['name' => '', 'other' => 'kept']);

        $this->assertTrue($field->validate($data));
        $this->assertSame([], $field->errors);
        $this->assertFalse($data->has('name'));
        $this->assertSame('kept', $data->get('other'));
    }

    public function testTheDefaultFilterCanBeConfiguredThroughGetFilter(): void
    {
        $field = new Text('bio');
        $field->init();
        $field->getFilter((new StringFilter())->name)->config->set('authTags', ['b']);
        $data = new FormData(['bio' => ' <b>bold</b><i>italic</i> ']);

        $field->filter($data);

        $this->assertSame('<b>bold</b>italic', $field->value);
        $this->assertSame('<b>bold</b>italic', $data->get('bio'));
    }

    public function testAFieldLeftWithoutFiltersFallsBackToAFreshStringFilter(): void
    {
        $name = (new StringFilter())->name;
        $field = new Text('bio');
        $field->init();
        $field->getFilter($name)->config->set('authTags', ['b']);
        $field->removeFilter($name);
        $this->assertNull($field->getFilter($name));
        $data = new FormData(['bio' => ' <b>bold</b><i>italic</i> ']);

        $field->filter($data);

        $this->assertSame('bolditalic', $field->value, 'the configured filter is gone: every tag is stripped');
    }

    public function testFiltersRunInTheOrderTheyWereAdded(): void
    {
        $field = new Text('tags');
        $field->init();
        $field->setFilters([new ArrayFilter()]);
        $data = new FormData(['tags' => ' php, <i>twig</i> ,, less ']);

        $field->filter($data);

        $this->assertSame(['php', 'twig', 'less'], $field->value);
        $this->assertSame(['php', 'twig', 'less'], $data->get('tags'));
    }

    public function testWithNoCheckSkipsTheBuiltInCheckOfTheFieldType(): void
    {
        $checked = new Email('email');
        $checked->setValue('not-an-email');
        $this->assertFalse($checked->validate(new FormData(['email' => 'not-an-email'])));

        $unchecked = new Email('email');
        $unchecked->withNoCheck();
        $unchecked->setValue('not-an-email');
        $this->assertTrue($unchecked->validate(new FormData(['email' => 'not-an-email'])));
        $this->assertSame([], self::messages($unchecked));
    }

    public static function names(): array
    {
        return [
            'plain'                => ['', false, 'title'],
            'prefixed'             => ['article', false, 'article[title]'],
            'array'                => ['', true, 'title[]'],
            'prefixed array'       => ['article', true, 'article[title][]'],
        ];
    }

    #[DataProvider('names')]
    public function testTheRenderedName(string $prefix, bool $arrayName, string $expected): void
    {
        $field = new Text('title');
        $field->setPrefix($prefix);
        $field->withArrayName($arrayName);

        $this->assertSame($expected, $field->toData()['attrs']['name']);
    }

    public function testStateFlagsAndAutocompleteAreRenderedWhenSet(): void
    {
        $field = new Text('title');
        $field->setAutocomplete('organization')->withRequired()->withDisabled()->withReadonly();

        $attrs = $field->toData()['attrs'];

        $this->assertSame('organization', $attrs['autocomplete']);
        $this->assertSame('true', $attrs['required']);
        $this->assertSame('true', $attrs['disabled']);
        $this->assertSame('true', $attrs['readonly']);
    }

    public function testNoStateFlagsOrAutocompleteAreRenderedByDefault(): void
    {
        $attrs = (new Text('title'))->toData()['attrs'];

        $this->assertArrayNotHasKey('autocomplete', $attrs);
        $this->assertArrayNotHasKey('required', $attrs);
        $this->assertArrayNotHasKey('disabled', $attrs);
        $this->assertArrayNotHasKey('readonly', $attrs);
    }

    public function testInputAttributesAreRenderedWhenSet(): void
    {
        $field = new Text('zip');
        $field->setPlaceholder('75001')->setPattern('[0-9]{5}')->setMaxlength(5);
        $field->setValue('69002');

        $attrs = $field->toData()['attrs'];

        $this->assertSame('text', $attrs['type']);
        $this->assertSame('69002', $attrs['value']);
        $this->assertSame('75001', $attrs['placeholder']);
        $this->assertSame('[0-9]{5}', $attrs['pattern']);
        $this->assertSame(5, $attrs['maxlength']);
    }

    public function testEmptyInputAttributesAreLeftOut(): void
    {
        $field = new Text('zip');
        $field->setMaxlength(0);

        $attrs = $field->toData()['attrs'];

        $this->assertSame('', $attrs['value']);
        $this->assertArrayNotHasKey('placeholder', $attrs);
        $this->assertArrayNotHasKey('pattern', $attrs);
        $this->assertArrayNotHasKey('maxlength', $attrs);
    }

    public function testTheZeroStringIsRenderedAsAValue(): void
    {
        $field = new Text('count');
        $field->setValue('0');

        $this->assertSame('0', $field->toData()['attrs']['value']);
    }

    public function testADisabledFieldIsRenderedAsStaticText(): void
    {
        $field = new Text('name');
        $field->setValue('Jane');
        $field->withDisabled();

        $data = $field->toData();

        $this->assertTrue($data['static']);
        $this->assertSame('Jane', $data['staticValue']);
        $this->assertSame('Jane', $data['value']);
    }

    public function testADisabledEmptyFieldShowsItsPlaceholderAsStaticText(): void
    {
        $field = new Text('name');
        $field->setPlaceholder('not filled in yet');
        $field->withDisabled();

        $data = $field->toData();

        $this->assertTrue($data['static']);
        $this->assertSame('not filled in yet', $data['staticValue']);
        $this->assertArrayNotHasKey('value', $data);
    }

    public function testAnEnabledFieldIsNotStatic(): void
    {
        $field = new Text('name');
        $field->setValue('Jane');

        $data = $field->toData();

        $this->assertArrayNotHasKey('static', $data);
        $this->assertArrayNotHasKey('staticValue', $data);
        $this->assertSame('Jane', $data['value']);
    }

    /**
     * D22-7 (1.2.0): a clone is an independent copy — it used to start without
     * placeholder, pattern, value and default. Only the position resets (the
     * copy is placed anew, Element::__clone()).
     */
    public function testACloneKeepsTheInstanceState(): void
    {
        $field = new Text('name');
        $field->setPlaceholder('Your name')->setPattern('[a-z]+')->setPosition(4);
        $field->setDefault('Anonymous');
        $field->setValue('Jane');

        $copy = clone $field;
        $copy->setValue('John');

        $this->assertSame('Your name', $copy->placeholder);
        $this->assertSame('[a-z]+', $copy->pattern);
        $this->assertSame(0, $copy->getPosition());
        $this->assertSame('Anonymous', $copy->default);
        $this->assertSame('Jane', $field->value, 'the original keeps its own value');
    }

    public function testARequiredFieldWithoutAnyValueFails(): void
    {
        $field = new Text('name');
        $field->withRequired();

        $this->assertFalse($field->validate(new FormData([])));
        $this->assertSame(FormError::REQUIRED, $field->errors[0]->code);
    }

    public function testFilteringAMissingValueGivesAnEmptyString(): void
    {
        $field = new Text('name');
        $data = new FormData([]);

        $field->filter($data);

        $this->assertSame('', $data->get('name'));
    }

    public function testANumericStringPositionIsAccepted(): void
    {
        $field = new Text('name');
        $field->setPosition('3');

        $this->assertSame(3, $field->toData()['position'] ?? null);
    }

    public function testSetRulesKeysTheRulesByName(): void
    {
        $field = new Text('name');
        $field->setRules([new CallbackRule()]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Rule already set for condition');

        $field->addRule(new CallbackRule());
    }
}
