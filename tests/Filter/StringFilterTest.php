<?php

declare(strict_types=1);

namespace JDZ\Form\Tests\Filter;

use PHPUnit\Framework\TestCase;
use JDZ\Form\Filter\StringFilter;
use JDZ\Form\Field\Text;
use JDZ\Form\FormData;

class StringFilterTest extends TestCase
{
    private StringFilter $filter;

    protected function setUp(): void
    {
        $this->filter = new StringFilter();
    }

    public function testTrimsWhitespace(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '  hello  ']);

        $this->filter->execute($field, $data);

        $this->assertSame('hello', $data->get('test'));
    }

    public function testStripsHtmlTags(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '<b>bold</b>']);

        $this->filter->execute($field, $data);

        $this->assertStringNotContainsString('<b>', $data->get('test'));
    }

    public function testRemovesScriptTags(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '<script>alert("xss")</script>hello']);

        $this->filter->execute($field, $data);

        $this->assertStringNotContainsString('<script>', $data->get('test'));
        $this->assertStringContainsString('hello', $data->get('test'));
    }

    public function testHandlesEmptyString(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '']);

        $this->filter->execute($field, $data);

        $this->assertSame('', $data->get('test'));
    }

    public function testHandlesPlainText(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => 'plain text']);

        $this->filter->execute($field, $data);

        $this->assertSame('plain text', $data->get('test'));
    }

    public function testSetsFieldValue(): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => '  trimmed  ']);

        $this->filter->execute($field, $data);

        $this->assertSame('trimmed', $field->value);
    }

    public function testKeepsZero(): void
    {
        // "0" is a value: empty() must not turn it into the empty string
        $field = new Text('test');
        $data = new FormData(['test' => '0']);

        $this->filter->execute($field, $data);

        $this->assertSame('0', $data->get('test'));
    }

    /**
     * A bare "&" made DOMDocument::loadHTML() emit PHP warnings on every save
     * of a value like "Dupont & Fils". The stored form is unchanged: the
     * filter keeps its entity-encoded output (&amp; &lt; &gt;), which the
     * sites' renderers expect.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('ampersands')]
    public function testABareAmpersandRaisesNoWarning(string $posted, string $stored): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => $posted]);

        $this->filter->execute($field, $data);

        $this->assertSame($stored, $data->get('test'));
    }

    /**
     * The removal loop walked the LIVE getElementsByTagName() list forward
     * while removing from it: a second <script> was a null item, an \Error
     * the catch (\Exception) never saw — the submit died with a 500.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('scripts')]
    public function testEveryScriptBlockIsDropped(string $posted, string $stored): void
    {
        $field = new Text('test');
        $data = new FormData(['test' => $posted]);

        $this->filter->execute($field, $data);

        $this->assertSame($stored, $data->get('test'));
    }

    public static function scripts(): array
    {
        return [
            'one' => ['ok<script>x()</script>', 'ok'],
            'two' => ['<p>ok</p><script>x()</script><script>y()</script>', 'ok'],
            'three' => ['a<script>1</script>b<script>2</script>c<script>3</script>', 'abc'],
        ];
    }

    public static function ampersands(): array
    {
        return [
            'a company' => ['Dupont & Fils', 'Dupont &amp; Fils'],
            'a query string' => ['https://x.fr/?a=1&b=2', 'https://x.fr/?a=1&amp;b=2'],
            'a comparison' => ['a < b', 'a &lt; b'],
        ];
    }

    public function testTrimsAFormFeedOnEveryPhpVersion(): void
    {
        // PHP 8.6 trim() strips "\f" by default; the explicit list gives 8.2 to 8.5 the same result
        $field = new Text('test');
        $data = new FormData(['test' => "\f hello \f"]);

        $this->filter->execute($field, $data);

        $this->assertSame('hello', $data->get('test'));
    }
}
