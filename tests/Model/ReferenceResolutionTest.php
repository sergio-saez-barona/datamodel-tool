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
 * The resolution kinds of a reference (lazy, volatile, remote): syntax and semantic checks
 */
final class ReferenceResolutionTest extends TestCase
{
    public function testTheKindsAreStoredInTheModel(): void
    {
        $dir = sys_get_temp_dir() . '/datamodel-kind-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml',
                "package Demo.Kinds {\n class P { name : EString; }\n class A {\n"
                . " i -> P ?;\n l -> P ? is lazy;\n v -> P [] is volatile;\n r -> P { name } is remote;\n }\n}\n");
            $tool = dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool) . ' check --json '
                . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output, $status);
            self::assertSame(0, $status, implode("\n", $output));
            $json = file_get_contents($dir . '/model.cdml.json');
            preg_match_all('/"name": "(i|l|v|r)",.*?"resolutionKind": "(\w+)"/s', $json, $matches);
            $kinds = array_combine($matches[1], $matches[2]);
            self::assertSame(['i' => 'immediate', 'l' => 'lazy', 'v' => 'volatile', 'r' => 'remote'], $kinds);
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }

    public function testRemoteIsNotAReservedWord(): void
    {
        [$status, $output] = $this->check("class A { remote : EInt; other -> A ? is remote; }\n class B { remote -> A ?; }");
        self::assertSame(0, $status, $output);
        self::assertStringNotContainsString('(EE)', $output);
    }

    public function testOwnerReferencesAcceptAResolutionKind(): void
    {
        [$status, $output] = $this->check(
            "class Item { box ->> content : Box ? is lazy; }\n class Box { content -> box : Item ?; }");
        self::assertSame(0, $status, $output);
        self::assertStringNotContainsString('(EE)', $output);
    }

    /**
     * @return array<string, array{string, string}> body of the package, expected error
     */
    public static function invalidModels(): array
    {
        return [
            'remote with a flag' => [
                "class A { r -> A ? is remote transient; }", "Syntax error. Unexpected IDENT (transient)"],
            'lazy with a visibility' => [
                "class A { r -> A ? is lazy public; }", "Syntax error. Unexpected IDENT (public)"],
            'containment' => [
                "class A { r => A ? is lazy; }", "Resolution kind 'lazy' is not valid for a containment reference"],
            'inverse end' => [
                "class Item { box ->> content : Box ?; }\n class Box { content -> box : Item ? is volatile; }",
                "Resolution kind 'volatile' is not valid for the inverse end of a bidirectional reference"],
            'refinement' => [
                "class A { r -> A ?; s -> A ? refines r is lazy; }",
                "A refinement uses the resolution kind of the refined reference"],
            'remote to a class that is not serializable' => [
                "class T is transient { x : EInt; }\n class A { r -> T ? is remote; }",
                "Remote reference 'r' needs a serializable class"],
        ];
    }

    #[DataProvider('invalidModels')]
    public function testInvalidUses(string $body, string $expected): void
    {
        [, $output] = $this->check($body);
        self::assertStringContainsString('(EE)', $output);
        self::assertStringContainsString($expected, $output);
    }

    /**
     * @return array{int, string}
     */
    private function check(string $body): array
    {
        $dir = sys_get_temp_dir() . '/datamodel-kind-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', "package Demo.Kinds {\n$body\n}\n");
            $tool = dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' check ' . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output, $status);
            return [$status, implode("\n", $output)];
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
