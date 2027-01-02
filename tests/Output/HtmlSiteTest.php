<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Output;

use PHPUnit\Framework\TestCase;
use Ssaezba\DataModel\Output\Html\HtmlSite;

final class HtmlSiteTest extends TestCase
{
    private string $directory;

    private const BASE = "/** Common types */\npackage Demo.Base {\n    class Item { name : EString; }\n" .
        "    enum Kind { A as \"a\", B as \"b\" }\n}\n";

    private const MAIN = "import \"base.cdml\" as Base;\n\n// The shop <b>&\npackage Demo.Shop {\n" .
        "    class Shop extends Base::Item {\n\tkind : Base::Kind = A; /* tab, ñ */\n" .
        "        items => Item [] ; other -> Shop ?; count : EInt = 007;\n    }\n" .
        "    class Item { }\n}\n";

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . "/html-site-" . uniqid();
        mkdir($this->directory);
        file_put_contents("{$this->directory}/base.cdml", self::BASE);
        file_put_contents("{$this->directory}/main.cdml", self::MAIN);
    }

    protected function tearDown(): void
    {
        foreach (glob("{$this->directory}/{,out/}*", GLOB_BRACE) as $file) {
            is_file($file) && unlink($file);
        }
        is_dir("{$this->directory}/out") && rmdir("{$this->directory}/out");
        rmdir($this->directory);
    }

    private function page(string $name): string
    {
        return file_get_contents("{$this->directory}/out/{$name}");
    }

    private function text(string $page): string
    {
        preg_match('~<pre class="cdml">(.*)</pre>~s', $page, $matches);
        return html_entity_decode(strip_tags($matches[1]), ENT_QUOTES, "UTF-8");
    }

    private function write(): void
    {
        $site = new HtmlSite();
        $site->addFile("{$this->directory}/main.cdml");
        $site->write("{$this->directory}/out");
    }

    public function testPageHasTheTextOfTheSource(): void
    {
        $this->write();
        $this->assertSame(self::MAIN, $this->text($this->page("main.cdml.html")));
        $this->assertSame(self::BASE, $this->text($this->page("base.cdml.html")));
    }

    public function testImportedFilesGetAPageAndTheIndexListsThem(): void
    {
        $this->write();
        $index = $this->page("index.html");
        $this->assertStringContainsString('href="main.cdml.html"', $index);
        $this->assertStringContainsString('href="base.cdml.html"', $index);
        $this->assertFileExists("{$this->directory}/out/cdml.css");
    }

    public function testTypesLinkToTheirDeclaration(): void
    {
        $this->write();
        $page = $this->page("main.cdml.html");
        $this->assertStringContainsString('<span class="cdml-declaration cdml-class" id="Shop">Shop</span>', $page);
        // Type of the same file (its own Item, not the imported one)
        $this->assertStringContainsString('<a class="cdml-type" href="#Item" title="class Item (main.cdml)">Item</a>',
            $page);
        // Qualified names
        $this->assertStringContainsString('href="base.cdml.html#Item"', $page);
        $this->assertStringContainsString('href="base.cdml.html#Kind"', $page);
        $this->assertStringContainsString('<span class="cdml-alias">Base</span>', $page);
        $this->assertStringContainsString('id="Item"', $this->page("base.cdml.html"));
        // A recursive reference links to the page itself
        $this->assertStringContainsString('<a class="cdml-type" href="#Shop"', $page);
    }

    public function testMembersAreNotLinks(): void
    {
        $this->write();
        $page = $this->page("main.cdml.html");
        $this->assertStringNotContainsString('>items</a>', $page);
        $this->assertStringNotContainsString('>kind</a>', $page);
        // EString is not declared in these files: no link
        $this->assertStringNotContainsString('>EString</a>', $this->page("base.cdml.html"));
    }

    public function testCommentsKeywordsAndEscaping(): void
    {
        $this->write();
        $page = $this->page("main.cdml.html");
        $this->assertStringContainsString('<span class="cdml-comment">// The shop &lt;b&gt;&amp;', $page);
        $this->assertStringContainsString('<span class="cdml-doc">/** Common types */</span>',
            $this->page("base.cdml.html"));
        $this->assertStringContainsString('<span class="cdml-keyword">extends</span>', $page);
        $this->assertStringContainsString('<span class="cdml-number">007</span>', $page);
    }

    public function testImplicitImportsLinkPlainNames(): void
    {
        $site = new HtmlSite(["Base" => "base.cdml"]);
        set_include_path(get_include_path() . PATH_SEPARATOR . $this->directory);
        $site->addFile("{$this->directory}/main.cdml");
        $site->write("{$this->directory}/out");
        $this->assertSame(self::MAIN, $this->text($this->page("main.cdml.html")));
        $this->assertCount(2, $site->getPages());
    }

    public function testFileWithSyntaxErrorsIsStillShown(): void
    {
        file_put_contents("{$this->directory}/main.cdml", "package { class ; ;; }\n");
        $this->write();
        $this->assertSame("package { class ; ;; }\n", $this->text($this->page("main.cdml.html")));
    }

    public function testLineNumbersAreAColumnApartFromTheText(): void
    {
        $site = new HtmlSite([], true);
        $site->addFile("{$this->directory}/main.cdml");
        $site->write("{$this->directory}/out");
        $page = $this->page("main.cdml.html");
        $this->assertStringContainsString("<pre class=\"cdml-numbers\" aria-hidden=\"true\">1\n2\n3", $page);
        $this->assertStringContainsString("9\n10</pre>", $page);
        $this->assertStringNotContainsString("10\n11</pre>", $page);
        $this->assertSame(self::MAIN, $this->text($page));
        // No column without the option
        $this->write();
        $this->assertStringNotContainsString("cdml-numbers\"", $this->page("main.cdml.html"));
    }

    public function testOwnStyleSheet(): void
    {
        file_put_contents("{$this->directory}/mine.css", "body { color: red; }\n");
        $site = new HtmlSite([], false, "{$this->directory}/mine.css");
        $site->addFile("{$this->directory}/main.cdml");
        $site->write("{$this->directory}/out");
        $this->assertSame("body { color: red; }\n", $this->page("cdml.css"));
        $this->assertStringContainsString('href="cdml.css"', $this->page("main.cdml.html"));
        unlink("{$this->directory}/mine.css");
    }

    public function testMissingStyleSheet(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new HtmlSite([], false, "{$this->directory}/none.css");
    }

    public function testMissingFile(): void
    {
        $this->expectException(\Exception::class);
        (new HtmlSite())->addFile("{$this->directory}/none.cdml");
    }
}
