<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Code;

use PHPUnit\Framework\TestCase;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\DataModel\Code\Dependencies\DependencyUse;
use Ssaezba\DataModel\Code\Dependencies\TypeDependencies;
use Ssaezba\DataModel\Facades\Model;
use Ssaezba\DataModel\Model\EClassifier;

final class TypeDependenciesTest extends TestCase
{
    private const MODEL = <<<'EOT'
package Demo.Dep {
    enum Status { Open as "open", Closed as "closed" }
    record Price { amount : EDouble; }
    interface Named { label() : EString; }
    class Item is abstract {
        name : EString;
        price : Price;
        describe() : EString;
    }
    class Product extends Item implements Named {
        stock : EInt = 0;
        status : Status = Open;
    }
    class Shop {
        products => Product { name };
        featured -> Product ?;
        cost(q : Price) : Price;
        pick(p : Product) -> Product;
    }
}
EOT;

    /** @var array<string, EClassifier> */
    private static array $types = [];

    public static function setUpBeforeClass(): void
    {
        $root = dirname(__DIR__, 2);
        $file = tempnam(sys_get_temp_dir(), "dep") . ".cdml";
        file_put_contents($file, self::MODEL);
        set_include_path(get_include_path() . PATH_SEPARATOR . $root . "/vendor/ssaezba/datamodel-core/cdml");
        ob_start();
        try {
            $app = require $root . "/bootstrap/app.php";
            Config::load("cdml");
            app()->resolve("parser")->parseFile($file, false);
        } finally {
            ob_end_clean();
            unlink($file);
        }
        foreach (Model::getSpec()->getPackage()->getTypes() as $type) {
            self::$types[$type->getName()] = $type;
        }
    }

    private function uses(string $type, string $dependency): int
    {
        return TypeDependencies::for(self::$types[$type])->getUsesOf(self::$types[$dependency] ?? $this->findCore($dependency));
    }

    private function findCore(string $name): EClassifier
    {
        foreach (self::$types as $type) {
            foreach (TypeDependencies::for($type)->getUses() as $entry) {
                if ($entry['classifier']->getName() === $name) {
                    return $entry['classifier'];
                }
            }
        }
        $this->fail("Unknown type '$name'");
    }

    public function testParentAndInterface(): void
    {
        $this->assertSame(DependencyUse::Parent, $this->uses("Product", "Item") & DependencyUse::Parent);
        $this->assertSame(DependencyUse::Parent, $this->uses("Product", "Named") & DependencyUse::Parent);
        $this->assertSame(DependencyUse::Parent, $this->uses("Item", "EClass") & DependencyUse::Parent);
    }

    public function testValueTypes(): void
    {
        $this->assertSame(DependencyUse::Value, $this->uses("Item", "Price"));
        $this->assertSame(DependencyUse::Value, $this->uses("Product", "Status"));
        $this->assertSame(DependencyUse::Value, $this->uses("Price", "EDouble"));
    }

    public function testReferencesAreNotValues(): void
    {
        $uses = $this->uses("Shop", "Product");
        $this->assertSame(DependencyUse::Reference, $uses & DependencyUse::Reference);
        $this->assertSame(DependencyUse::Implementation, $uses & DependencyUse::Implementation);
        $this->assertSame(0, $uses & (DependencyUse::Value | DependencyUse::Parent));
    }

    public function testSignatureUses(): void
    {
        $price = $this->uses("Shop", "Price");
        $this->assertSame(DependencyUse::Signature | DependencyUse::Value, $price);
        $this->assertSame(DependencyUse::Signature, $this->uses("Shop", "Product") & DependencyUse::Signature);
        $this->assertSame(DependencyUse::Signature | DependencyUse::Value, $this->uses("Named", "EString"));
    }

    public function testOwnTypeIsSkippedAndClassifiersByUse(): void
    {
        $dependencies = TypeDependencies::for(self::$types["Product"]);
        $this->assertSame(0, $dependencies->getUsesOf(self::$types["Product"]));
        $names = array_map(fn($c) => $c->getName(), $dependencies->getClassifiers(DependencyUse::Parent));
        $this->assertSame(["Item", "Named"], $names);
    }
}
