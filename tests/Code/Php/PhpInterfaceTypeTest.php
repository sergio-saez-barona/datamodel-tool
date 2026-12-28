<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Code\Php;

use PHPUnit\Framework\TestCase;

final class PhpInterfaceTypeTest extends TestCase
{
    public function testInterfacesAndImplementingClasses(): void
    {
        $dir = sys_get_temp_dir() . '/datamodel-interface-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', <<<'CDML'
package Demo.Shop {
    interface Named {
        getName() : EString;
        rename(name : EString);
    }
    class Item implements Named {
        name : EString;
    }
}
CDML);
            $tool = dirname(__DIR__, 3) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' php -o ' . escapeshellarg($dir . '/out')
                . ' ' . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output, $status);
            self::assertSame(0, $status, implode("\n", $output));

            $file = $dir . '/out/php/Demo/Shop/Named.php';
            self::assertFileExists($file);
            $code = file_get_contents($file);
            self::assertStringContainsString('public function getName(): string;', $code);
            self::assertStringContainsString('public function rename(string $name): void;', $code);
            self::assertStringNotContainsString('abstract public function', $code);

            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $lint, $lintStatus);
            self::assertSame(0, $lintStatus, implode("\n", $lint));

            $item = file_get_contents($dir . '/out/php/Demo/Shop/Item.php');
            self::assertStringContainsString('class Item extends \\Ssaezba\\DataModelCore\\EClass implements Named', $item);
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
