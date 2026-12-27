<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Filter;

use JDZ\Form\Field;
use JDZ\Form\Field\Color;
use JDZ\Form\Field\Date;
use JDZ\Form\Field\Datetime;
use JDZ\Form\Field\Email;
use JDZ\Form\Field\Month;
use JDZ\Form\Field\Number;
use JDZ\Form\Field\Tel;
use JDZ\Form\Field\Text;
use JDZ\Form\Field\Time;
use JDZ\Form\Field\Url;
use JDZ\Form\Field\Week;
use JDZ\Form\Field\Year;
use JDZ\Form\Filter;
use JDZ\Form\Filter\ArrayFilter;
use JDZ\Form\Filter\BoolFilter;
use JDZ\Form\Filter\CallbackFilter;
use JDZ\Form\Filter\ColorFilter;
use JDZ\Form\Filter\DateFilter;
use JDZ\Form\Filter\DecimalFilter;
use JDZ\Form\Filter\EmailFilter;
use JDZ\Form\Filter\IntFilter;
use JDZ\Form\Filter\StringFilter;
use JDZ\Form\Filter\TelFilter;
use JDZ\Form\Filter\TimeFilter;
use JDZ\Form\Filter\UrlFilter;
use JDZ\Form\FormData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D17 (2026-10-10): every filter but Array and Bool inherited the name "raw",
 * and Field::addFilter() keeps one filter per name — so a field's own filter
 * (email, url, tel, colour, number, date, time) was dropped behind the
 * StringFilter, and in the sites, which never call Field::init(), it was never
 * attached at all.
 */
class FilterNamesTest extends TestCase
{
    public static function names(): array
    {
        return [
            'string' => [StringFilter::class, 'string'],
            'email' => [EmailFilter::class, 'email'],
            'color' => [ColorFilter::class, 'color'],
            'date' => [DateFilter::class, 'date'],
            'int' => [IntFilter::class, 'int'],
            'decimal' => [DecimalFilter::class, 'decimal'],
            'tel' => [TelFilter::class, 'tel'],
            'time' => [TimeFilter::class, 'time'],
            'url' => [UrlFilter::class, 'url'],
            'bool' => [BoolFilter::class, 'bool'],
            'array' => [ArrayFilter::class, 'array'],
        ];
    }

    #[DataProvider('names')]
    public function testEveryFilterHasItsOwnName(string $class, string $name): void
    {
        $this->assertSame($name, (new $class())->name);
    }

    public function testTwoCallbackFiltersCanSitOnOneField(): void
    {
        $first = new CallbackFilter(['callback' => static fn($field, $data) => $data->set('a', 'first')]);
        $second = new CallbackFilter(['callback' => static fn($field, $data) => $data->set('b', 'second')]);

        $this->assertStringStartsWith('callback', $first->name);
        $this->assertNotSame($first->name, $second->name);

        $field = (new Text('a'))->setFilters([$first, $second]);
        $data = new FormData(['a' => 'x']);
        $field->filter($data);

        $this->assertSame(['first', 'second'], [$data->get('a'), $data->get('b')]);
    }

    /**
     * The sites' path: a field set on a row, never init()ed, filtered on submit.
     *
     * [field, posted, stored]
     */
    public static function postedValues(): array
    {
        return [
            'text: tags stripped' => [static fn() => new Text('f'), '<b>gras</b>', 'gras'],
            'email: lower case' => [static fn() => new Email('f'), ' Jean.Dupont@Example.COM ', 'jean.dupont@example.com'],
            'tel: spaces stripped' => [static fn() => new Tel('f'), '06 12 34 56 78', '0612345678'],
            'url: a scheme for a bare domain' => [static fn() => new Url('f'), 'example.com/page', 'http://example.com/page'],
            'url: a relative path stays' => [static fn() => new Url('f'), '/contact', '/contact'],
            'url: an anchor stays' => [static fn() => new Url('f'), '#tarifs', '#tarifs'],
            'url: a query stays' => [static fn() => new Url('f'), '?page=2', '?page=2'],
            'url: https kept' => [static fn() => new Url('f'), 'https://example.com', 'https://example.com'],
            'color: shorthand expanded' => [static fn() => new Color('f'), 'abc', '#AABBCC'],
            'color: empty stays empty' => [static fn() => new Color('f'), '', ''],
            'color: garbage is black' => [static fn() => new Color('f'), 'notacolor', '#000000'],
            'number: an int' => [static fn() => new Number('f'), '42', 42],
            'number: zero is a value' => [static fn() => new Number('f'), '0', 0],
            'number: signed when asked' => [static fn() => (new Number('f'))->withUnsigned(false), '-5', -5],
            'date: kept' => [static fn() => new Date('f'), '2024-06-15', '2024-06-15'],
            'date: garbage is empty' => [static fn() => new Date('f'), '15/06/2024', ''],
            'month: stored as its first day' => [static fn() => new Month('f'), '2024-06', '2024-06-01'],
            'week: stored as its monday' => [static fn() => new Week('f'), '2024-W23', '2024-06-03'],
            'datetime: the T form' => [static fn() => new Datetime('f'), '2024-06-15T10:30', '2024-06-15 10:30:00'],
            'year: kept' => [static fn() => new Year('f'), '2024', '2024'],
            'time: kept' => [static fn() => new Time('f'), '09:30', '09:30'],
        ];
    }

    #[DataProvider('postedValues')]
    public function testAFieldRunsItsOwnFilterWithoutInit(\Closure $make, mixed $posted, mixed $stored): void
    {
        /** @var Field $field */
        $field = $make();
        $data = new FormData(['f' => $posted]);

        $field->filter($data);

        $this->assertSame($stored, $data->get('f'));
        $this->assertSame($stored, $field->getValue());
    }

    public function testInitAndFilterDoNotStackTheSameFilterTwice(): void
    {
        $field = new Email('f');
        $field->init();
        $field->init();
        $field->filter(new FormData(['f' => 'A@B.FR']));

        $this->assertSame(['string', 'email'], array_keys($this->filtersOf($field)));
    }

    public function testFiltersSetByHandReplaceTheFieldDefaults(): void
    {
        // a consumer that sets its own filters keeps them alone, as before
        $field = (new Email('f'))->setFilters([new TelFilter()]);
        $data = new FormData(['f' => 'A B@C.FR']);

        $field->filter($data);

        $this->assertSame(['tel'], array_keys($this->filtersOf($field)));
    }

    public function testNumberFindsItsIntFilter(): void
    {
        $field = new Number('f');
        $field->init();

        $this->assertInstanceOf(IntFilter::class, $field->getFilter('int'));

        $field->withUnsigned(false)->withFloat();
        $data = new FormData(['f' => '-2.5']);
        $field->filter($data);

        $this->assertSame(-2.5, $data->get('f'));
    }

    public function testADecimalNumberFindsItsDecimalFilter(): void
    {
        $field = new Number('f', []);
        $reflection = new \ReflectionProperty(Number::class, 'decimal');
        $reflection->setValue($field, true);
        $field->init();

        $this->assertInstanceOf(DecimalFilter::class, $field->getFilter('decimal'));
    }

    /**
     * @return array<string, Filter>
     */
    private function filtersOf(Field $field): array
    {
        return (new \ReflectionProperty(Field::class, 'filters'))->getValue($field);
    }
}
