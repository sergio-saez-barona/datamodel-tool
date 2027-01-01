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
use Ssaezba\DataModelCore\EFactoryRegistry;
use Ssaezba\DataModelCore\EResource;
use Ssaezba\DataModelCore\JSONDeserializer;
use Ssaezba\DataModelCore\JSONFileResolver;
use Ssaezba\DataModelCore\JSONSerializer;
use Ssaezba\DataModelCore\ReferenceResolutionException;
/**
 * Generates a model with the three resolution kinds (lazy, volatile, remote) and uses the result with the
 * datamodel-core runtime
 */
final class ReferenceResolutionGeneratedTest extends TestCase
{
    private const MODEL = <<<'CDML'
package Test.Resolution {
    class Product {
        name : EString;
    }
    class Shop {
        name : EString;
        lazyOne -> Product ? is lazy;
        volatileOne -> Product ? is volatile;
        remoteOne -> Product ? is remote;
        lazyList -> Product [] is lazy;
        volatileList -> Product [] is volatile;
        remoteList -> Product [] is remote;
        lazyMap -> Product { name } is lazy;
        volatileMap -> Product { name } is volatile;
        remoteMap -> Product { name } is remote;
        normal -> Product ?;
    }
    class LazyItem {
        box ->> lazyContent : Box ? is lazy;
    }
    class VolatileItem {
        box ->> volatileContent : Box ? is volatile;
    }
    class RemoteItem {
        box ->> remoteContent : Box ? is remote;
    }
    class Box {
        lazyContent -> box : LazyItem ?;
        volatileContent -> box : VolatileItem ?;
        remoteContent -> box : RemoteItem ?;
    }
}
CDML;
    private static string $dir = '';

    public static function setUpBeforeClass(): void
    {
        self::$dir = sys_get_temp_dir() . '/datamodel-resolution-tests-' . bin2hex(random_bytes(6));
        mkdir(self::$dir);
        file_put_contents(self::$dir . '/model.cdml', self::MODEL);
        $tool = dirname(__DIR__, 3) . '/bin/cdt-datamodel-tool';
        foreach (['php', 'php -s json'] as $options) {
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool) . ' ' . $options
                . ' -o ' . escapeshellarg(self::$dir . '/out') . ' ' . escapeshellarg(self::$dir . '/model.cdml') . ' 2>&1',
                $output, $status);
            self::assertSame(0, $status, implode("\n", $output));
        }
        $base = self::$dir . '/out/php/Test/Resolution';
        foreach (glob($base . '/*.php') as $file) {
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $lint, $lintStatus);
            self::assertSame(0, $lintStatus, implode("\n", $lint));
        }
        spl_autoload_register(function (string $class) use ($base) {
            $prefix = 'Test\\Resolution\\';
            if (str_starts_with($class, $prefix) && is_file($file = $base . '/' . substr($class, strlen($prefix)) . '.php')) {
                require_once $file;
            }
        });
    }

    public static function tearDownAfterClass(): void
    {
        exec('rm -rf ' . escapeshellarg(self::$dir));
    }

    protected function setUp(): void
    {
        // The factory, the reader and the writer of the package register themselves when they are loaded
        class_exists(\Test\Resolution\ResolutionFactory::class);
        class_exists(\Test\Resolution\ResolutionJSONReader::class);
        class_exists(\Test\Resolution\ResolutionJSONWriter::class);
        EFactoryRegistry::getInstance()->unsetEResource();
    }

    private static function read(string $eType, string $eId, array $fields, EResource $resource): \Ssaezba\DataModelCore\EClass
    {
        return JSONDeserializer::getInstance()->readInto(
            json_encode(['eType' => "Test.Resolution/{$eType}", 'eId' => $eId] + $fields), $resource, false);
    }

    public function testLazyIsResolvedWhenAnotherDocumentIsReadIntoTheSameResource(): void
    {
        $resource = EResource::create();
        $shop = self::read('Shop', 's1', [
            'lazyOne' => 'p1', 'lazyList' => ['p1', 'p2'], 'lazyMap' => ['two' => 'p2'],
        ], $resource);
        self::assertSame('p1', $shop->getLazyOneRef());
        self::assertSame(['p1', 'p2'], $shop->getLazyListRefs());
        $p1 = self::read('Product', 'p1', ['name' => 'one'], $resource);
        $p2 = self::read('Product', 'p2', ['name' => 'two'], $resource);
        self::assertSame($p1, $shop->getLazyOne());
        self::assertSame([$p1, $p2], $shop->getLazyList());
        self::assertSame($p2, $shop->findInLazyMap('two'));
        self::assertSame([], $shop->getLazyListRefs());
    }

    public function testVolatileIsResolvedInEveryAccess(): void
    {
        $resource = EResource::create();
        $shop = self::read('Shop', 's1', ['volatileOne' => 'p1', 'volatileList' => ['p1'], 'volatileMap' => ['a' => 'p1']], $resource);
        $first = self::read('Product', 'p1', ['name' => 'first'], $resource);
        self::assertSame($first, $shop->getVolatileOne());
        self::assertSame([$first], $shop->getVolatileList());
        self::assertSame($first, $shop->findInVolatileMap('a'));
        $resource->removeFromContents('p1');
        $second = self::read('Product', 'p1', ['name' => 'second'], $resource);
        self::assertSame($second, $shop->getVolatileOne());
        self::assertSame([$second], $shop->getVolatileList());
        $resource->removeFromContents('p1');
        $this->expectException(ReferenceResolutionException::class);
        $shop->getVolatileOne();
    }

    public function testRemoteIsFetchedThroughTheFileResolverCachedAndRefreshed(): void
    {
        $file = self::$dir . '/product.json';
        $write = fn(string $name) => file_put_contents($file, json_encode(['eType' => 'Test.Resolution/Product', 'eId' => 'r1', 'name' => $name]));
        $write('first');
        $uri = 'file://' . $file;
        $resource = EResource::create();
        $resource->addToRemoteResolvers(JSONFileResolver::create(), 'file');
        $shop = self::read('Shop', 's1', ['remoteOne' => $uri, 'remoteList' => [$uri], 'remoteMap' => ['k' => $uri]], $resource);
        $first = $shop->getRemoteOne();
        self::assertSame('first', $first->getName());
        $write('second');
        self::assertSame($first, $shop->getRemoteOne());
        self::assertSame([$first], $shop->getRemoteList());
        self::assertSame($first, $shop->findInRemoteMap('k'));
        $shop->refreshRemoteOne();
        self::assertSame('second', $shop->getRemoteOne()->getName());
        $shop->refreshRemoteList();
        $shop->refreshRemoteMap();
        self::assertSame('second', $shop->getRemoteList()[0]->getName());
        self::assertSame('second', $shop->getRemoteMap()['k']->getName());
        // The references are written as they were read
        $written = json_decode(JSONSerializer::getInstance()->write($shop), true);
        self::assertSame([$uri, [$uri], ['k' => $uri]], [$written['remoteOne'], $written['remoteList'], $written['remoteMap']]);
        // The error has the URI and the reason
        unlink($file);
        try {
            $shop->refreshRemoteOne();
            self::fail('The file does not exist');
        } catch (ReferenceResolutionException $e) {
            self::assertStringContainsString("Cannot fetch '{$uri}': cannot read the file", $e->getMessage());
        }
        self::assertSame('second', $shop->getRemoteOne()->getName());
    }

    public function testNormalReferencesMustStillBeSelfContained(): void
    {
        $shop = \Test\Resolution\Shop::create();
        $shop->setLazyOneRef('elsewhere');
        $shop->addToVolatileListRef('elsewhere');
        $shop->setRemoteOneRef('file:///elsewhere.json');
        // Deferred references are written as they are, without resolving them
        $written = json_decode(JSONSerializer::getInstance()->write($shop), true);
        self::assertSame('elsewhere', $written['lazyOne']);
        self::assertSame(['elsewhere'], $written['volatileList']);
        $shop->setNormal($product = \Test\Resolution\Product::create());
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("referenced object(s) are not in the serialized data: '{$product->getEId()}' (in 'normal')");
        JSONSerializer::getInstance()->write($shop);
    }

    public function testOwnerReferencesLinkTheOtherEndWhenTheyAreResolved(): void
    {
        $file = self::$dir . '/box.json';
        file_put_contents($file, json_encode(['eType' => 'Test.Resolution/Box', 'eId' => 'b2']));
        $uri = 'file://' . $file;
        $resource = EResource::create();
        $resource->addToRemoteResolvers(JSONFileResolver::create(), 'file');
        $lazy = self::read('LazyItem', 'i1', ['box' => 'b1'], $resource);
        $volatile = self::read('VolatileItem', 'i2', ['box' => 'b1'], $resource);
        $remote = self::read('RemoteItem', 'i3', ['box' => $uri], $resource);
        $box = self::read('Box', 'b1', [], $resource);
        // The inverse end is empty until the owner is resolved
        self::assertNull($box->getLazyContent());
        self::assertNull($box->getVolatileContent());
        self::assertSame($box, $lazy->getBox());
        self::assertSame($lazy, $box->getLazyContent());
        self::assertSame($box, $volatile->getBox());
        self::assertSame($volatile, $box->getVolatileContent());
        self::assertSame($remote, $remote->getBox()->getRemoteContent());
        // The owner is written without resolving anything
        $item = self::read('LazyItem', 'i4', ['box' => 'elsewhere'], $resource);
        $written = json_decode(JSONSerializer::getInstance()->write($item), true);
        self::assertSame('elsewhere', $written['box']);
    }

    public function testImmediateReferencesGenerateNoDeferredCode(): void
    {
        $dir = self::$dir . '/plain';
        mkdir($dir);
        file_put_contents($dir . '/plain.cdml', "package Test.Plain {\n class P { name : EString; }\n class S { one -> P ?; many -> P []; map -> P { name }; }\n}\n");
        $tool = dirname(__DIR__, 3) . '/bin/cdt-datamodel-tool';
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool) . ' php -s json -o ' . escapeshellarg($dir . '/out') . ' '
            . escapeshellarg($dir . '/plain.cdml') . ' 2>&1', $output, $status);
        self::assertSame(0, $status, implode("\n", $output));
        foreach (glob($dir . '/out/php/Test/Plain/*.php') as $file) {
            $code = file_get_contents($file);
            self::assertDoesNotMatchRegularExpression('/Refs?\b/', $code, $file);
            self::assertStringNotContainsString('EReferenceResolution', $code, $file);
            self::assertStringNotContainsString('Deferred', $code, $file);
        }
    }
}
