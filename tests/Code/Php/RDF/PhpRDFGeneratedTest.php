<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Code\Php\RDF;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ssaezba\DataModelCore\EFactoryRegistry;
use Ssaezba\DataModelCore\EResource;

/**
 * Generates the RDF serialization (php -s rdf) of a model: the code, its errors and, if ssaezba/datamodel-rdf is
 * installed, its use with the runtime
 */
final class PhpRDFGeneratedTest extends TestCase
{
    private const Model = <<<'CDML'
extension "http://example.org/ns/gen#" as gen;
extension "http://purl.org/dc/terms/" as dcterms;
package Test.Gen with rdf::vocabulary = gen {
    enum Color { Red, Green }
    record Point { x : EInt; y : EInt; }
    class Item with rdf details path = "/items/" {
        name : EString with cdml::key = true;
        color : Color;
        point : Point;
        tags : EString [];
        label : EString with rdf::property = "dcterms:title";
    }
    class Holder {
        title : EString;
        items => Item { name };
        lazyOne -> Item ? is lazy;
        volatileList -> Item [] is volatile;
        remoteOne -> Item ? is remote;
        main -> Item ?;
    }
}
CDML;

    private static string $dir = '';

    public static function setUpBeforeClass(): void
    {
        self::$dir = sys_get_temp_dir() . '/datamodel-rdf-gen-tests-' . bin2hex(random_bytes(6));
        mkdir(self::$dir);
        file_put_contents(self::$dir . '/model.cdml', self::Model);
        foreach (['php', 'php -s rdf'] as $options) {
            [$status, $output] = self::tool($options . ' -o ' . escapeshellarg(self::$dir . '/out'), self::$dir . '/model.cdml');
            self::assertSame(0, $status, $output);
        }
        $base = self::$dir . '/out/php/Test/Gen';
        foreach (glob($base . '/*.php') as $file) {
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $lint, $lintStatus);
            self::assertSame(0, $lintStatus, implode("\n", $lint));
        }
        spl_autoload_register(function (string $class) use ($base) {
            $prefix = 'Test\\Gen\\';
            if (str_starts_with($class, $prefix) && is_file($file = $base . '/' . substr($class, strlen($prefix)) . '.php')) {
                require_once $file;
            }
        });
    }

    public static function tearDownAfterClass(): void
    {
        exec('rm -rf ' . escapeshellarg(self::$dir));
    }

    /**
     * @return array{int, string}
     */
    private static function tool(string $options, string $file): array
    {
        $tool = dirname(__DIR__, 4) . '/bin/cdt-datamodel-tool';
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool) . ' ' . $options . ' ' . escapeshellarg($file) . ' 2>&1', $output, $status);
        return [$status, implode("\n", $output)];
    }

    public function testTheWriterAndTheReaderHaveTheDeducedAndTheAnnotatedNames(): void
    {
        $writer = file_get_contents(self::$dir . '/out/php/Test/Gen/GenRDFWriter.php');
        $reader = file_get_contents(self::$dir . '/out/php/Test/Gen/GenRDFReader.php');
        self::assertStringContainsString('class GenRDFWriter extends RDFWriter', $writer);
        self::assertStringContainsString('class GenRDFReader extends RDFReader', $reader);
        // deduced from the vocabulary
        self::assertStringContainsString("Item::eType => 'http://example.org/ns/gen#Item'", $writer);
        self::assertStringContainsString("'http://example.org/ns/gen#title'", $writer);
        self::assertStringContainsString("'http://example.org/ns/gen#Point'", $writer);
        // annotated
        self::assertStringContainsString("'http://purl.org/dc/terms/title'", $writer);
        self::assertStringContainsString("Item::eType => '/items/'", $writer);
        self::assertStringContainsString("Item::eType => \$obj->getName()", $writer);
        self::assertStringContainsString("'http://example.org/ns/gen#Item' => Item::eType", $reader);
        // registered
        self::assertStringContainsString('RDFSerializer::getInstance()->addToWriters(new GenRDFWriter());', $writer);
        self::assertStringContainsString('RDFDeserializer::getInstance()->registerReader(new GenRDFReader());', $reader);
        // the file of the model is not touched by the serialization
        self::assertStringNotContainsString('RDF', file_get_contents(self::$dir . '/out/php/Test/Gen/Item.php'));
    }

    public function testTheJsonSerializationIsNotAffectedByTheRdfOne(): void
    {
        [$status, $output] = self::tool('php -s json -o ' . escapeshellarg(self::$dir . '/json'), self::$dir . '/model.cdml');
        self::assertSame(0, $status, $output);
        self::assertFileExists(self::$dir . '/json/php/Test/Gen/GenJSONWriter.php');
        self::assertFileDoesNotExist(self::$dir . '/json/php/Test/Gen/GenRDFWriter.php');
    }

    /**
     * @return array<string, array{string, string}> package, expected message
     */
    public static function invalidForRdf(): array
    {
        return [
            'no vocabulary' => ["package Test.Plain { class A { n : EString; } }",
                "Package 'Test.Plain' needs 'with rdf::vocabulary = <alias>' to generate RDF"],
            'a map of values' => ["extension \"http://x.org/#\" as x;\npackage Test.M with rdf::vocabulary = x { class A { m : EString {}; } }",
                "Attribute 'm' of 'A': a map of values cannot be written in RDF"],
            'a map of lazy references' => ["extension \"http://x.org/#\" as x;\npackage Test.M with rdf::vocabulary = x { class B { n : EString; } class A { m -> B { n } is lazy; } }",
                "Reference 'm' of 'A': a map with resolution kind 'lazy' cannot be written in RDF"],
        ];
    }

    #[DataProvider('invalidForRdf')]
    public function testModelsThatCannotBeWrittenAsRdf(string $model, string $expected): void
    {
        $dir = self::$dir . '/invalid-' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir . '/model.cdml', $model);
        // They are valid models: only the generation of the RDF fails
        [$status, $output] = self::tool('check', $dir . '/model.cdml');
        self::assertStringNotContainsString('(EE)', $output);
        [$status, $output] = self::tool('php -s rdf -o ' . escapeshellarg($dir . '/out'), $dir . '/model.cdml');
        self::assertStringContainsString($expected, $output);
        self::assertNotSame(0, $status, $output);
        self::assertDirectoryDoesNotExist($dir . '/out/php');
    }

    public function testSerializationOfOtherLanguagesIsNotAvailable(): void
    {
        [$status, $output] = self::tool('c++ -s rdf -o ' . escapeshellarg(self::$dir . '/cpp'), self::$dir . '/model.cdml');
        self::assertStringContainsString("No serializer registered for 'serializer.c++.rdf'", $output);
        self::assertNotSame(0, $status);
    }

    public function testRoundTripWithTheRuntime(): void
    {
        if (!class_exists(\Ssaezba\DataModelRdf\RDFSerializer::class)) {
            self::markTestSkipped('ssaezba/datamodel-rdf is not installed (it is not a dependency of the tool)');
        }
        class_exists(\Test\Gen\GenFactory::class);
        class_exists(\Test\Gen\GenRDFWriter::class);
        class_exists(\Test\Gen\GenRDFReader::class);
        EFactoryRegistry::getInstance()->unsetEResource();
        $resource = EResource::create();
        $holder = \Test\Gen\Holder::create();
        $holder->setTitle('H');
        $item = \Test\Gen\Item::create();
        $item->setName('a');
        $item->setColor(\Test\Gen\Color::Green);
        $item->setLabel('Label');
        $item->addToTags('t1');
        $point = \Test\Gen\Point::create();
        $point->setX(3);
        $item->setPoint($point);
        $holder->addToItems($item);
        $holder->setMain($item);
        $resource->addToContents($holder);
        $resource->addToContents($item);
        $holder->setLazyOne($item);
        $holder->addToVolatileListRef($item->getEId());
        $holder->setRemoteOneRef('http://other.example.org/items/r');
        $base = 'http://example.org/holders/1';
        $serializer = \Ssaezba\DataModelRdf\RDFSerializer::getInstance();
        $xml = $serializer->write($holder, false, $base);
        self::assertStringContainsString('rdf:about="http://example.org/items/a"', $xml);
        $read = \Ssaezba\DataModelRdf\RDFDeserializer::getInstance()->read($xml, true);
        $again = $serializer->write($read);
        self::assertTrue(\EasyRdf\Isomorphic::isomorphic(self::graph($xml), self::graph($again)));
        $readItem = $read->getItems()['a'];
        self::assertSame(\Test\Gen\Color::Green, $readItem->getColor());
        self::assertSame('Label', $readItem->getLabel());
        self::assertSame(3, $readItem->getPoint()->getX());
        self::assertSame($readItem, $read->getMain());
        self::assertSame($readItem, $read->getLazyOne());
        self::assertSame([$readItem], array_values($read->getVolatileList()));
        self::assertSame('http://other.example.org/items/r', $read->getRemoteOneRef());
    }

    private static function graph(string $xml): \EasyRdf\Graph
    {
        $graph = new \EasyRdf\Graph();
        $graph->parse($xml, 'rdfxml');
        return $graph;
    }
}
