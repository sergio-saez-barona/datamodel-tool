<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Code\Php\JSON;

use PHPUnit\Framework\TestCase;

final class PhpJSONPackageTest extends TestCase
{
    public function testSerializationGenerationSkipsInterfaces(): void
    {
        $dir = sys_get_temp_dir() . '/datamodel-json-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', <<<'CDML'
package Demo.Shop {
    interface Named {
        getName() : EString;
    }
    class Item {
        name : EString;
    }
}
CDML);
            $tool = dirname(__DIR__, 4) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' php -s json -o ' . escapeshellarg($dir . '/out')
                . ' ' . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output, $status);
            self::assertSame(0, $status, implode("\n", $output));

            $writer = $dir . '/out/php/Demo/Shop/ShopJSONWriter.php';
            $reader = $dir . '/out/php/Demo/Shop/ShopJSONReader.php';
            self::assertFileExists($writer);
            self::assertFileExists($reader);
            self::assertStringContainsString('insertItemFields', file_get_contents($writer));
            self::assertStringContainsString('extractItemFields', file_get_contents($reader));
            self::assertStringNotContainsString('insertNamedFields', file_get_contents($writer));
            self::assertStringNotContainsString('extractNamedFields', file_get_contents($reader));
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
