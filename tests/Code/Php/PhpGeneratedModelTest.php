<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Code\Php;

use PHPUnit\Framework\TestCase;

/**
 * Generates the example model of doc/OUTPUT.md (record, enumeration, EDouble, containment map, optional reference)
 * and loads the result
 */
final class PhpGeneratedModelTest extends TestCase
{
    public function testGeneratedModelLoadsAndWorks(): void
    {
        $dir = sys_get_temp_dir() . '/datamodel-model-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/shop.cdml', <<<'CDML'
package Test.Shop {
    enum Status {
        Open as "open",
        Closed as "closed"
    }
    record Price {
        amount : EDouble;
        currency : EString;
    }
    class Item is abstract {
        name : EString;
        price : Price;
    }
    class Product extends Item {
        stock : EInt = 0;
    }
    class Shop {
        status : Status = Open;
        products => Product { name };
        featured -> Product ?;
    }
}
CDML);
            $tool = dirname(__DIR__, 3) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' php -o ' . escapeshellarg($dir . '/out')
                . ' ' . escapeshellarg($dir . '/shop.cdml') . ' 2>&1', $output, $status);
            self::assertSame(0, $status, implode("\n", $output));

            $base = $dir . '/out/php/Test/Shop';
            foreach (glob($base . '/*.php') as $file) {
                exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $lint, $lintStatus);
                self::assertSame(0, $lintStatus, implode("\n", $lint));
            }
            spl_autoload_register(function (string $class) use ($base) {
                $prefix = 'Test\\Shop\\';
                if (str_starts_with($class, $prefix) && is_file($file = $base . '/' . substr($class, strlen($prefix)) . '.php')) {
                    require $file;
                }
            });

            $price = \Test\Shop\Price::create();
            self::assertSame(0.0, $price->getAmount());
            $price->setAmount(1.5);
            $price->setCurrency('EUR');
            $product = \Test\Shop\Product::create();
            $product->setName('pen');
            $product->setPrice($price);
            self::assertSame(1.5, $product->getPrice()->getAmount());
            self::assertSame(0, $product->getStock());
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
