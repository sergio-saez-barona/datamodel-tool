<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Output;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The cdml command writes the model in the canonical layout and it reads back as the same model
 */
final class CdmlOutputTest extends TestCase
{
    private const LOCATION_KEYS = ["tokenFilename", "tokenLine", "tokenColumn"];

    private string $work;

    protected function setUp(): void
    {
        $this->work = sys_get_temp_dir() . "/cdml-output-" . bin2hex(random_bytes(6));
        mkdir("{$this->work}/in", 0777, true);
        mkdir("{$this->work}/out");
    }

    protected function tearDown(): void
    {
        exec("rm -rf " . escapeshellarg($this->work));
    }

    /**
     * @return array<string, array{string}> Models of the repository and a model with every construct
     */
    public static function models(): array
    {
        $root = dirname(__DIR__, 2);
        return [
            "every construct" => [__DIR__ . "/models/all-constructs.cdml"],
            "the model of the tool" => ["{$root}/spec/model/datamodel.cdml"],
        ];
    }

    private function tool(string ...$arguments): string
    {
        $tool = dirname(__DIR__, 2) . "/bin/cdt-datamodel-tool";
        exec(escapeshellarg(PHP_BINARY) . " " . escapeshellarg($tool) . " "
            . implode(" ", array_map("escapeshellarg", $arguments)) . " 2>&1", $output);
        return implode("\n", $output);
    }

    /**
     * JSON of the model, without the locations
     */
    private function json(string $file): array
    {
        $this->tool("check", "--json", "--normalize-ids", "-I", dirname($file), $file);
        $this->assertFileExists("{$file}.json");
        $clean = function (mixed $value) use (&$clean): mixed {
            if (!is_array($value)) {
                return $value;
            }
            $result = [];
            foreach ($value as $key => $item) {
                if (!in_array($key, self::LOCATION_KEYS, true)) {
                    $result[$key] = $clean($item);
                }
            }
            return $result;
        };
        return $clean(json_decode(file_get_contents("{$file}.json"), true));
    }

    #[DataProvider("models")]
    public function testOutputReadsAsTheSameModel(string $model): void
    {
        $name = basename($model);
        copy($model, "{$this->work}/in/{$name}");
        $this->tool("cdml", "-I", dirname($model), "-o", "{$this->work}/out", "{$this->work}/in/{$name}");
        $this->assertFileExists("{$this->work}/out/{$name}");
        $this->assertEquals($this->json("{$this->work}/in/{$name}"), $this->json("{$this->work}/out/{$name}"));
    }

    #[DataProvider("models")]
    public function testOutputIsTheCanonicalLayout(string $model): void
    {
        $name = basename($model);
        copy($model, "{$this->work}/in/{$name}");
        $this->tool("cdml", "-I", dirname($model), "-o", "{$this->work}/out", "{$this->work}/in/{$name}");
        mkdir("{$this->work}/again");
        $this->tool("cdml", "-I", dirname($model), "-o", "{$this->work}/again", "{$this->work}/out/{$name}");
        $this->assertFileEquals("{$this->work}/out/{$name}", "{$this->work}/again/{$name}");
    }

    public function testDocumentationCommentsAreKeptAndOtherCommentsAreNot(): void
    {
        file_put_contents("{$this->work}/in/m.cdml", <<<'CDML'
/** The shop
 * model */
package Demo.Shop {
    // not kept
    /** An item. */
    class Item {
        /* not kept */
        name : EString;
        //* Doc of a line comment
        describe (/** the mode */ mode : EString) : EString;
    }
    enum Kind { /** first */ A as "a", B as "b" }
}
CDML);
        $this->tool("cdml", "-o", "{$this->work}/out", "{$this->work}/in/m.cdml");
        $expected = <<<'CDML'
/**
 * The shop
 * model
 */
package Demo.Shop {
    /** An item. */
    class Item {
        name : EString;
        /** Doc of a line comment */
        describe (/** the mode */ mode : EString) : EString;
    }
    enum Kind {
        /** first */
        A as "a",
        B as "b"
    }
}
CDML;
        $this->assertSame($expected, rtrim(file_get_contents("{$this->work}/out/m.cdml")));
    }

    public function testFileWithErrorsIsNotWritten(): void
    {
        file_put_contents("{$this->work}/in/bad.cdml", "package P { class A extends Missing; }\n");
        $output = $this->tool("cdml", "-o", "{$this->work}/out", "{$this->work}/in/bad.cdml");
        $this->assertStringContainsString("(EE)", $output);
        $this->assertFileDoesNotExist("{$this->work}/out/bad.cdml");
    }
}
