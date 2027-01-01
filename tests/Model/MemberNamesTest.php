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
 * The attributes and the references of a class share one namespace, also with the inherited ones
 */
final class MemberNamesTest extends TestCase
{
    /**
     * @return array<string, array{string, string}> body of the package, expected error
     */
    public static function invalidModels(): array
    {
        return [
            'attribute then reference' => [
                "class B { x : EInt; }\n class A { name : EString; name -> B ?; }",
                "Attribute 'name' has the same name as a reference of class 'A'"],
            'reference then attribute' => [
                "class B { x : EInt; }\n class A { name -> B ?; name : EString; }",
                "Attribute 'name' has the same name as a reference of class 'A'"],
            'attribute overwrites an attribute' => [
                "class A { name : EString; }\n class C extends A { name : EInt; }",
                "Attribute 'name' is trying to overwrite an inherited attribute"],
            'attribute overwrites a reference' => [
                "class B { x : EInt; }\n class A { b -> B ?; }\n class C extends A { b : EInt; }",
                "Attribute 'b' is trying to overwrite an inherited reference"],
            'reference overwrites an attribute' => [
                "class B { x : EInt; }\n class A { b : EInt; }\n class C extends A { b -> B ?; }",
                "Reference 'b' is trying to overwrite an inherited attribute"],
        ];
    }

    #[DataProvider('invalidModels')]
    public function testSameNameIsAnError(string $body, string $expected): void
    {
        [, $output] = $this->check($body);
        self::assertStringContainsString('(EE)', $output);
        self::assertStringContainsString($expected, $output);
    }

    public function testDifferentNamesAreValid(): void
    {
        [, $output] = $this->check("class B { x : EInt; }\n class A { name : EString; b -> B ?; }\n"
            . " class C extends A { other : EInt; c -> B ?; }");
        self::assertStringNotContainsString('(EE)', $output);
    }

    /**
     * @return array{int, string}
     */
    private function check(string $body): array
    {
        $dir = sys_get_temp_dir() . '/datamodel-names-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', "package Demo.Names {\n$body\n}\n");
            $tool = dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' check ' . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output, $status);
            return [$status, implode("\n", $output)];
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
