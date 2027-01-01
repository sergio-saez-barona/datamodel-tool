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
use Ssaezba\DataModel\Code\ReservedWords;

/**
 * The names that the generators cannot write because they are reserved words of the language
 */
final class ReservedWordsTest extends TestCase
{
    /**
     * Compares the list of PHP with the PHP that runs the tests: every word of the list must be rejected by `php -l`
     * as the name of a class, and the words that look alike (predefined classes, contextual keywords) must be
     * accepted. If a new PHP reserves another word, this test fails and the list has to grow.
     */
    public function testPhpListMatchesPhp(): void
    {
        $wrongly = array_filter(ReservedWords::PhpWords, fn($word) => $this->phpAccepts($word));
        self::assertSame([], array_values($wrongly), 'Words of the list that PHP accepts as a class name');

        $missing = [];
        foreach (['Enum', 'Order', 'Item', 'Data', 'Type', 'Value', 'Exception', 'DateTime', 'Closure', 'Directory',
                     'Error', 'Attribute', 'Resource', 'Double', 'From', 'Fiber', 'Generator', 'Stringable'] as $word) {
            if (!$this->phpAccepts($word)) {
                $missing[] = $word;
            }
            self::assertFalse(ReservedWords::isReserved($word, ReservedWords::Php), "'$word' is valid in PHP");
        }
        self::assertSame([], $missing, 'Valid names that PHP rejects');
    }

    /**
     * The same with the C++ compiler, if there is one. The keywords of the technical specifications and of C++26 are
     * in the list (cppreference.com) but g++ does not implement them as such.
     */
    public function testCppListMatchesTheCompiler(): void
    {
        exec('g++ --version 2>&1', $out, $status);
        if ($status !== 0) {
            self::markTestSkipped('g++ is not installed');
        }
        $notInGcc = ['atomic_cancel', 'atomic_commit', 'atomic_noexcept', 'contract_assert', 'synchronized'];
        $wrongly = [];
        foreach (ReservedWords::CppWords as $word) {
            if (!in_array($word, $notInGcc, true) && $this->cppAccepts($word)) {
                $wrongly[] = $word;
            }
        }
        self::assertSame([], $wrongly, 'Words of the list that g++ accepts as a class name');
        foreach (['Class', 'Struct', 'Int', 'final', 'override', 'import', 'module', 'item', 'data'] as $word) {
            self::assertTrue($this->cppAccepts($word), "'$word' is valid in C++");
            self::assertFalse(ReservedWords::isReserved($word, ReservedWords::Cpp), "'$word' is valid in C++");
        }
    }

    /**
     * The same with GNAT, if the file that sets up its environment is given in GNAT_SETENV (for instance
     * `GNAT_SETENV=~/setenv-gnat-alire-2.1.rc vendor/bin/phpunit`): the system gcc has no Ada compiler, and the
     * environment of Alire is not active by default. GNAT does not reserve `parallel` (an extension of Ada 2022).
     */
    public function testAdaListMatchesTheCompiler(): void
    {
        $setenv = getenv('GNAT_SETENV');
        if (!$setenv || !is_file($setenv)) {
            self::markTestSkipped('GNAT_SETENV is not set: the Ada compiler is not available');
        }
        $wrongly = [];
        foreach (ReservedWords::AdaWords as $word) {
            if ($word !== 'parallel' && $this->adaAccepts($setenv, $word)) {
                $wrongly[] = $word;
            }
        }
        self::assertSame([], $wrongly, 'Words of the list that GNAT accepts as a type name');
        foreach (['item', 'data', 'value', 'order', 'name', 'final', 'override', 'import', 'module'] as $word) {
            self::assertTrue($this->adaAccepts($setenv, $word), "'$word' is valid in Ada");
            self::assertFalse(ReservedWords::isReserved($word, ReservedWords::Ada), "'$word' is valid in Ada");
        }
    }

    public function testCaseOfEachLanguage(): void
    {
        foreach (['Extends', 'USE', 'use', 'Function', 'NULL', 'Int', 'Static', 'Iterable'] as $word) {
            self::assertTrue(ReservedWords::isReserved($word, ReservedWords::Php), "PHP: $word");
        }
        foreach (['Task', 'TASK', 'task', 'Type', 'Entry', 'Range', 'Record', 'Delay'] as $word) {
            self::assertTrue(ReservedWords::isReserved($word, ReservedWords::Ada), "Ada: $word");
        }
        // C++ is case sensitive: only the lower case keywords
        self::assertTrue(ReservedWords::isReserved('class', ReservedWords::Cpp));
        self::assertTrue(ReservedWords::isReserved('operator', ReservedWords::Cpp));
        self::assertFalse(ReservedWords::isReserved('Class', ReservedWords::Cpp));
        self::assertFalse(ReservedWords::isReserved('Operator', ReservedWords::Cpp));
        self::assertFalse(ReservedWords::isReserved('Task', ReservedWords::Cpp));
    }

    public function testListsAreLowerCaseAndWithoutDuplicates(): void
    {
        foreach (['Php' => ReservedWords::PhpWords, 'C++' => ReservedWords::CppWords, 'Ada' => ReservedWords::AdaWords] as $language => $words) {
            self::assertSame(array_values(array_unique($words)), $words, "$language: duplicated words");
            self::assertSame(array_map('strtolower', $words), $words, "$language: words must be in lower case");
        }
    }

    /**
     * @return array<string, array{string, string, string}> body of the package, languages, expected text of the error
     */
    public static function invalidModels(): array
    {
        return [
            'PHP class' => ["class Extends { name : EString; }", 'php', "Class 'Extends' cannot be generated in PHP"],
            'PHP class in other case' => ["class USE { name : EString; }", 'php', "Class 'USE' cannot be generated in PHP"],
            'PHP interface' => ["interface Function { get() : EString; }", 'php', "Interface 'Function' cannot be generated in PHP"],
            'PHP record' => ["record Static { name : EString; }", 'php', "Record 'Static' cannot be generated in PHP"],
            'PHP enumeration' => ["enum Int { A as \"a\", B as \"b\" }", 'php', "Enumeration 'Int' cannot be generated in PHP"],
            'PHP enumeration literal' => ["enum Kind { Class as \"c\", Other as \"o\" }", 'php', "Literal of the enumeration 'Kind' 'Class' cannot be generated in PHP"],
            'Ada class' => ["class Task { name : EString; }", 'ada', "Class 'Task' cannot be generated in Ada"],
            'Ada record' => ["record Entry { name : EString; }", 'ada', "Record 'Entry' cannot be generated in Ada"],
            'Ada enumeration literal' => ["enum Kind { Record as \"r\", Other as \"o\" }", 'ada', "Literal of the enumeration 'Kind' 'Record' cannot be generated in Ada"],
            'Ada operation' => ["class Item { delay() : EInt; }", 'ada', "Operation of 'Item' 'delay' cannot be generated in Ada"],
            'Ada parameter' => ["class Item { run(type : EInt); }", 'ada', "Parameter of the operation 'run' 'type' cannot be generated in Ada"],
            'C++ class' => ["class class { name : EString; }", 'c++', "Class 'class' cannot be generated in C++"],
            'C++ operation' => ["class Item { delete() : EInt; }", 'c++', "Operation of 'Item' 'delete' cannot be generated in C++"],
            'C++ parameter' => ["class Item { run(new : EInt); }", 'c++', "Parameter of the operation 'run' 'new' cannot be generated in C++"],
            'several languages' => ["class Use { name : EString; }", 'php,ada', "Class 'Use' cannot be generated in PHP and Ada"],
            'all languages' => ["class Use { name : EString; }", 'all', "Class 'Use' cannot be generated in PHP and Ada"],
        ];
    }

    #[DataProvider('invalidModels')]
    public function testModelIsRejected(string $body, string $languages, string $expected): void
    {
        $output = $this->check($body, "--lang {$languages}");
        self::assertStringContainsString('(EE)', $output);
        self::assertStringContainsString($expected, $output);
    }

    public function testPackageNamesAreRejected(): void
    {
        $output = $this->check("class Item { x : EInt; }", "--lang ada", 'Demo.Task');
        self::assertStringContainsString("Package name 'Task' cannot be generated in Ada", $output);
        $output = $this->check("class Item { x : EInt; }", "--lang c++", 'Demo.namespace');
        self::assertStringContainsString("Package name 'namespace' cannot be generated in C++", $output);
        // PHP accepts them in a namespace
        $output = $this->check("class Item { x : EInt; }", "--lang php", 'Demo.Use');
        self::assertStringNotContainsString('(EE)', $output);
    }

    public function testNoLanguageNoCheck(): void
    {
        // check does not know the target: without --lang the names of every language are accepted
        self::assertStringNotContainsString('(EE)', $this->check("class Extends { name : EString; }"));
        // and a name that only Ada rejects is accepted when generating PHP
        self::assertStringNotContainsString('(EE)', $this->check("class Task { name : EString; }", "--lang php"));
    }

    public function testGenerationChecksItsOwnLanguage(): void
    {
        $dir = sys_get_temp_dir() . '/datamodel-reserved-gen-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', "package Probe.Model {\nclass Task { name : EString; }\n}\n");
            $tool = dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool';
            $run = function (string $command) use ($tool, $dir): string {
                exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool) . " {$command} -o "
                    . escapeshellarg($dir . '/out-' . preg_replace('/\W/', '', $command)) . ' '
                    . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output);
                return implode("\n", $output);
            };
            self::assertStringNotContainsString('(EE)', $run('php'));
            self::assertStringNotContainsString('(EE)', $run('c++'));
            self::assertStringContainsString("Class 'Task' cannot be generated in Ada", $run('ada'));
            self::assertDirectoryDoesNotExist($dir . '/out-ada');
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }

    public function testMembersAreAcceptedInEveryLanguage(): void
    {
        // Attributes and references are written with a prefix or a suffix (_class, getClass, Class_Value)
        $output = $this->check("class Other { x : EInt; }\nclass Item { class : EString; delete -> Other ?; function : EInt; }", "--lang all");
        self::assertStringNotContainsString('(EE)', $output);
        self::assertStringContainsString("package 'Probe.Model' OK", $output);
    }

    private function phpAccepts(string $word): bool
    {
        return $this->compiles('php', ".php", "<?php\nnamespace Probe;\nclass {$word} {}\n");
    }

    private function cppAccepts(string $word): bool
    {
        return $this->compiles('cpp', ".cpp", "class {$word} {};\n");
    }

    private function adaAccepts(string $setenv, string $word): bool
    {
        $dir = sys_get_temp_dir() . '/reserved-ada-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents("{$dir}/probe.ads", "package Probe is\n   type {$word} is null record;\nend Probe;\n");
            exec('bash -c ' . escapeshellarg('. ' . escapeshellarg($setenv) . ' >/dev/null 2>&1; cd ' . escapeshellarg($dir)
                . ' && gcc -c -gnats -gnat2022 probe.ads') . ' 2>&1', $output, $status);
            return $status === 0;
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }

    private function compiles(string $language, string $extension, string $code): bool
    {
        $file = tempnam(sys_get_temp_dir(), 'reserved-');
        rename($file, $file .= $extension);
        try {
            file_put_contents($file, $code);
            $command = $language === 'php'
                ? escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file)
                : 'g++ -std=c++20 -fsyntax-only ' . escapeshellarg($file);
            exec($command . ' 2>&1', $output, $status);
            return $status === 0;
        } finally {
            unlink($file);
        }
    }

    private function check(string $body, string $options = '', string $package = 'Probe.Model'): string
    {
        $dir = sys_get_temp_dir() . '/datamodel-reserved-tests-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            file_put_contents($dir . '/model.cdml', "package {$package} {\n{$body}\n}\n");
            $tool = dirname(__DIR__, 2) . '/bin/cdt-datamodel-tool';
            exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tool)
                . ' check ' . $options . ' ' . escapeshellarg($dir . '/model.cdml') . ' 2>&1', $output);
            return implode("\n", $output);
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
