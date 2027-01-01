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
 * A type of the wrong kind in `extends`, `implements` or a reference is a semantic error, not a crash
 */
final class ClassifierKindTest extends TestCase
{
    /**
     * @return array<string, array{string, string}> body of the package, expected text of the error
     */
    public static function invalidModels(): array
    {
        return [
            'implements a class' => [
                "class A { x : EInt; }\n class B implements A { y : EInt; }",
                "Unexpected type 'Kinds::A' (ClassType). Type of 'InterfaceType' kind is required"],
            'implements a record' => [
                "record R { x : EInt; }\n class B implements R { y : EInt; }",
                "Unexpected type 'Kinds::R' (RecordType). Type of 'InterfaceType' kind is required"],
            'implements an enumeration' => [
                "enum E { A as \"a\", B as \"b\" }\n class B implements E { y : EInt; }",
                "Unexpected type 'Kinds::E' (EnumType). Type of 'InterfaceType' kind is required"],
            'extends an interface' => [
                "interface I { get() : EInt; }\n class B extends I { y : EInt; }",
                "Unexpected type 'Kinds::I' (InterfaceType). Type of 'ClassType' kind is required"],
            'extends a record' => [
                "record R { x : EInt; }\n class B extends R { y : EInt; }",
                "Unexpected type 'Kinds::R' (RecordType). Type of 'ClassType' kind is required"],
            'reference to a record' => [
                "record R { x : EInt; }\n class B { r -> R ?; }",
                "Unexpected type 'Kinds::R' (RecordType). Type of 'ClassType' kind is required"],
        ];
    }

    #[DataProvider('invalidModels')]
    public function testWrongKindIsASemanticError(string $body, string $expected): void
    {
        $output = $this->check($body);
        self::assertStringNotContainsString('Fatal error', $output);
        self::assertStringContainsString('(EE)', $output);
        self::assertStringContainsString($expected, $output);
    }

    private function check(string $body): string
    {
        $dir = sys_get_temp_dir() . '/datamodel-kind-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', "package Probe.Kinds {\n{$body}\n}\n");
            $tool = dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' check ' . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output);
            return implode("\n", $output);
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
