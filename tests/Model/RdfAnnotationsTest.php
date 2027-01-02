<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The annotations of the RDF serialization (rdf::...) and the key (cdml::key): syntax in the package and semantic checks
 */
final class RdfAnnotationsTest extends TestCase
{
    private const Extensions = "extension \"http://example.org/ns/shop#\" as shop;\nextension \"http://purl.org/dc/terms/\" as dcterms;\n";

    public function testAModelWithAllTheAnnotationsIsValid(): void
    {
        [$status, $output] = $this->check(self::Extensions . <<<'CDML'
package Test.Shop with rdf::vocabulary = shop {
    enum Category { Office as "office", Toys as "toys" }
    record Address { street : EString; }
    class Product {
        name : EString with cdml::key = true;
        title : EString with rdf::property = "dcterms:title";
        full : EString with rdf::property = "http://example.org/other#full";
        other : EString with rdf::property = "label";
        address : Address with rdf::property = "dcterms:spatial";
        next -> Product ? with rdf::property = "dcterms:relation";
    }
    class Supplier with rdf details type = "dcterms:Agent", path = "/suppliers/" {
        name : EString with cdml::key = true;
    }
    class Special extends Supplier with rdf::type = "Special";
    record Point with rdf::type = "dcterms:Location" { x : EInt; }
}
CDML);
        self::assertSame(0, $status, $output);
        self::assertStringNotContainsString('(EE)', $output);
    }

    public function testTheAnnotationsOfThePackageFollowItsFlags(): void
    {
        [$status, $output] = $this->check(self::Extensions . "package Test.Shop is transient with rdf::vocabulary = shop { class A { n : EString; } }");
        self::assertSame(0, $status, $output);
        self::assertStringNotContainsString('(EE)', $output);
    }

    public function testAPackageWithoutAnnotationsIsNotChecked(): void
    {
        [$status, $output] = $this->check("package Test.Plain { class A { name : EString; } }");
        self::assertSame(0, $status, $output);
    }

    public function testTheAnnotationsOfThePackageAreInTheJsonOfTheModel(): void
    {
        $dir = sys_get_temp_dir() . '/datamodel-rdf-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', self::Extensions . "package Test.Shop with rdf::vocabulary = shop { class A { key : EString with cdml::key = true; } }\n");
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool') . ' check --json '
                . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output, $status);
            self::assertSame(0, $status, implode("\n", $output));
            $json = file_get_contents($dir . '/model.cdml.json');
            self::assertStringContainsString('"vocabulary"', $json);
            self::assertStringContainsString('"key"', $json);
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }

    /**
     * @return array<string, array{string, string}> model (after the extensions), expected error
     */
    public static function invalidModels(): array
    {
        $pkg = fn(string $body) => "package Test.Shop with rdf::vocabulary = shop {\n{$body}\n}";
        return [
            'unknown rdf detail' => [$pkg("class A with rdf::bogus = \"x\";"),
                "Annotation 'rdf' has no detail 'bogus' (valid: vocabulary, type, path, property)"],
            'unknown cdml detail' => [$pkg("class A { n : EString with cdml::bogus = true; }"),
                "Annotation 'cdml' has no detail 'bogus' (valid: key)"],
            'type in an enumeration' => [$pkg("enum E with rdf::type = \"X\" { A, B }"),
                "Detail 'rdf::type' is only valid in a class or record"],
            'property in a class' => [$pkg("class A with rdf::property = \"x\";"),
                "Detail 'rdf::property' is only valid in an attribute or reference"],
            'vocabulary in an attribute' => [$pkg("class A { n : EString with rdf::vocabulary = shop; }"),
                "Detail 'rdf::vocabulary' is only valid in a package"],
            'key in a class' => [$pkg("class A with cdml::key = true;"),
                "Detail 'cdml::key' is only valid in an attribute"],
            'vocabulary not declared' => ["package Test.Shop with rdf::vocabulary = nowhere { class A; }",
                "Vocabulary 'nowhere' is not declared: add extension \"<uri>\" as nowhere;"],
            'vocabulary that is not absolute' => ["extension \"shop\" as rel;\npackage Test.Shop with rdf::vocabulary = rel { class A; }",
                "The URI 'shop' of the extension 'rel' is not an absolute URI"],
            'unknown prefix' => [$pkg("class A { n : EString with rdf::property = \"nope:x\"; }"),
                "Unknown prefix 'nope' in 'rdf::property'. Declare it with: extension \"<uri>\" as nope;"],
            'not an XML name' => [$pkg("class A { n : EString with rdf::property = \"dcterms:a b\"; }"),
                "cannot be written in RDF/XML: the local name 'a b' is not a valid XML name"],
            'not an XML name in a URI' => [$pkg("class A with rdf::type = \"http://x.org/ns#1a\";"),
                "the local name '1a' is not a valid XML name"],
            'local name without vocabulary' => ["package Test.Shop { class A with rdf::type = \"Item\"; }",
                "'rdf::type = \"Item\"' needs 'rdf::vocabulary' in the package"],
            'property in a transient attribute' => [$pkg("class A { n : EString with rdf::property = \"x\" ; t : EString is transient with rdf::property = \"y\"; }"),
                "'rdf::property' has no effect in a transient attribute"],
            'type in a transient class' => [$pkg("class A is transient with rdf::type = \"x\";"),
                "'rdf::type' has no effect in a transient class"],
            'two attributes with the same property' => [$pkg("class A { a : EString; b : EString with rdf::property = \"a\"; }"),
                "Attributes 'a' and 'b' of 'A' map to the same RDF property 'http://example.org/ns/shop#a'"],
            'the same property as an inherited attribute' => [$pkg("class A { a : EString; }\nclass B extends A { b : EString with rdf::property = \"a\"; }"),
                "Attributes 'a' and 'b' of 'B' map to the same RDF property"],
            'two classes with the same type' => [$pkg("class A;\nclass B with rdf::type = \"A\";"),
                "Classes 'A' and 'B' map to the same RDF type 'http://example.org/ns/shop#A'"],
            'path without key' => [$pkg("class A with rdf::path = \"/a/\" { n : EString; }"),
                "'rdf::path' needs a key attribute and must start and end with '/'"],
            'path that does not end with a slash' => [$pkg("class A with rdf::path = \"/a\" { n : EString with cdml::key = true; }"),
                "'rdf::path' needs a key attribute and must start and end with '/'"],
            'key with another value' => [$pkg("class A { n : EString with cdml::key = false; }"),
                "'cdml::key' only accepts the value true"],
            'key that is not a string' => [$pkg("class A { n : EInt with cdml::key = true; }"),
                "Key attribute 'n' of 'A' must be of type EString (it is 'EInt')"],
            'key in an array' => [$pkg("class A { n : EString [] with cdml::key = true; }"),
                "Key attribute 'n' must be a single non-derived EString attribute of a class"],
            'key in a map' => [$pkg("class A { n : EString {} with cdml::key = true; }"),
                "Key attribute 'n' must be a single non-derived EString attribute of a class"],
            'key in a transient attribute' => [$pkg("class A { n : EString is transient with cdml::key = true; }"),
                "Key attribute 'n' must be a single non-derived EString attribute of a class"],
            'key in a derived attribute' => [$pkg("class A { n : EString is derived with cdml::key = true; }"),
                "Key attribute 'n' must be a single non-derived EString attribute of a class"],
            'key in a record' => [$pkg("record R { n : EString with cdml::key = true; }"),
                "Key attribute 'n' must be a single non-derived EString attribute of a class"],
            'two keys' => [$pkg("class A { a : EString with cdml::key = true; b : EString with cdml::key = true; }"),
                "Class 'A' has two key attributes: 'a' and 'b'"],
            'an own key and an inherited one' => [$pkg("class A { a : EString with cdml::key = true; }\nclass B extends A { b : EString with cdml::key = true; }"),
                "Class 'B' has two key attributes: 'a' and 'b'"],
            'rdf declared again' => ["extension \"http://example.org/rdf#\" as rdf;\npackage Test.Shop { class A; }",
                "rdf"],
            'cdml declared again' => ["extension \"http://example.org/cdml#\" as cdml;\npackage Test.Shop { class A; }",
                "cdml"],
        ];
    }

    #[DataProvider('invalidModels')]
    public function testInvalidAnnotations(string $model, string $expected): void
    {
        [, $output] = $this->check(self::Extensions . $model);
        self::assertStringContainsString('(EE)', $output);
        self::assertStringContainsString($expected, $output);
    }

    /**
     * @return array{int, string}
     */
    private function check(string $model): array
    {
        $dir = sys_get_temp_dir() . '/datamodel-rdf-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', $model . "\n");
            $tool = dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' check ' . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output, $status);
            return [$status, implode("\n", $output)];
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
