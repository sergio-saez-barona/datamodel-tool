<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Code;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An operation cannot have the name of an accessor that the generators write for a member
 */
final class AccessorNamesTest extends TestCase
{
    /**
     * @return array<string, array{string, string}> body of the package, expected text of the error
     */
    public static function clashes(): array
    {
        return [
            'getter' => [
                "class A { name : EString; getName() : EString; }",
                "operation 'getName' has the same name as the 'get' accessor 'getName' of attribute 'name'"],
            'setter' => [
                "class A { name : EString; setName(value : EString); }",
                "the 'set' accessor 'setName' of attribute 'name'"],
            'unset' => [
                "class A { name : EString; unsetName(); }",
                "the 'unset' accessor 'unsetName'"],
            'Ada names are not case sensitive' => [
                "class A { name : EString; get_name() : EString; }",
                "In ada, operation 'get_name' has the same name as the 'get' accessor 'Get_Name'"],
            'reference' => [
                "class B { x : EInt; }\n class A { b -> B ?; getB() -> B ?; }",
                "of reference 'b'"],
            'collection' => [
                "class B { x : EInt; }\n class A { items => B []; addToItems(item -> B); }",
                "the 'add' accessor 'addToItems' of reference 'items'"],
            'inherited accessor' => [
                "class A { name : EString; }\n class C extends A { getName() : EString; }",
                "of attribute 'name'"],
            'derived attribute' => [
                "class A { total : EInt is derived readonly; getTotal() : EInt; }",
                "the 'get' accessor 'getTotal'"],
            'renamed accessor' => [
                "class A { active : EBoolean with eData::get = \"is\"; isActive() : EBoolean; }",
                "the 'get' accessor 'isActive'"],
            'record' => [
                "record R { name : EString; getName() : EString; }",
                "of attribute 'name'"],
        ];
    }

    #[DataProvider('clashes')]
    public function testClashIsAnError(string $body, string $expected): void
    {
        self::assertStringContainsString($expected, $this->check($body));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validModels(): array
    {
        return [
            'accessors are not generated for readonly (no setter)' => [
                "class A { name : EString is readonly; setName(value : EString); }"],
            'accessors are not generated for writeonly (no getter)' => [
                "class A { name : EString is writeonly; getName() : EString; }"],
            'internal members have no accessors' => [
                "class A { name : EString is internal; getName() : EString; }"],
            'the accessor has another name' => [
                "class A { active : EBoolean with eData::get = \"is\"; getActive() : EBoolean; }"],
            'other names' => [
                "class A { name : EString; describe() : EString; getLabel() : EString; }"],
            'a map has no setter' => [
                "class B { x : EString; }\n class A { items => B { x }; setItems(value : EString); }"],
        ];
    }

    #[DataProvider('validModels')]
    public function testOtherNamesAreValid(string $body): void
    {
        self::assertStringNotContainsString('(EE)', $this->check($body));
    }

    private function check(string $body): string
    {
        $dir = sys_get_temp_dir() . '/datamodel-accessors-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', "package Demo.Accessors {\n$body\n}\n");
            $tool = dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' check ' . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output);
            return implode("\n", $output);
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
