<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code;

use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\ERecordType;

/**
 * Names of the model that the generators cannot write because the generated code would be invalid: the reserved words
 * of the target language.
 *
 * | Element                                  | PHP                        | C++                    | Ada                    |
 * |------------------------------------------|----------------------------|------------------------|------------------------|
 * | class, interface, record, enumeration    | reserved word (any case)   | keyword (lower case)   | reserved word (any case) |
 * | operation and its parameters             | valid                      | keyword                | reserved word          |
 * | package (each name of its path)          | valid                      | keyword                | reserved word          |
 * | enumeration literal                      | `class` only               | valid                  | reserved word          |
 * | attribute and reference                  | valid                      | valid                  | valid                  |
 *
 * PHP and Ada do not distinguish upper and lower case (`Extends`, `USE` and `use` are the same word) and C++ does (a
 * class called `Class` is valid, one called `class` is not). The attributes and references are written as members,
 * accessors and parameters with a prefix or a suffix (`_class`, `getClass`, `Class_Value`), which are always valid.
 * The only other PHP case is an enumeration literal called `class`: its constant would be `Status::Class`, and `class`
 * cannot be the name of a class constant.
 *
 * The PHP list is the result of generating a class for every reserved word of PHP 8.5 and running `php -l`; the
 * C++ and Ada lists are the keywords of cppreference.com and of the Reference Manual of Ada 2022 (section 2.9),
 * checked by generating code for each word and compiling it with g++ 15 (`-fsyntax-only`) and GNAT 15 (`-gnats`).
 * `tests/Code/ReservedWordsTest.php` repeats the check of PHP.
 */
final class ReservedWords
{
    public const Php = "php";
    public const Cpp = "c++";
    public const Ada = "ada";

    /** @var string[] */
    public const Languages = [self::Php, self::Cpp, self::Ada];

    /**
     * Reserved words of PHP (in lower case) that cannot be the name of a class, interface or enum
     * @var string[]
     */
    public const PhpWords = [
        // Keywords
        'abstract', 'and', 'array', 'as', 'break', 'callable', 'case', 'catch', 'class', 'clone', 'const', 'continue',
        'declare', 'default', 'die', 'do', 'echo', 'else', 'elseif', 'empty', 'enddeclare', 'endfor', 'endforeach',
        'endif', 'endswitch', 'endwhile', 'eval', 'exit', 'extends', 'final', 'finally', 'fn', 'for', 'foreach',
        'function', 'global', 'goto', 'if', 'implements', 'include', 'include_once', 'instanceof', 'insteadof',
        'interface', 'isset', 'list', 'match', 'namespace', 'new', 'or', 'print', 'private', 'protected', 'public',
        'readonly', 'require', 'require_once', 'return', 'static', 'switch', 'throw', 'trait', 'try', 'unset', 'use',
        'var', 'while', 'xor', 'yield', '__halt_compiler',
        // Names of types that PHP reserves
        'self', 'parent', 'int', 'float', 'bool', 'string', 'iterable', 'object', 'mixed', 'void', 'null', 'true',
        'false', 'never',
    ];

    /**
     * Keywords of C++ (cppreference.com, C++26 and the technical specifications), with the alternative tokens
     * (`and`, `not`, `xor`...)
     * @var string[]
     */
    public const CppWords = [
        'alignas', 'alignof', 'and', 'and_eq', 'asm', 'atomic_cancel', 'atomic_commit', 'atomic_noexcept', 'auto',
        'bitand', 'bitor', 'bool', 'break', 'case', 'catch', 'char', 'char8_t', 'char16_t', 'char32_t', 'class',
        'compl', 'concept', 'const', 'consteval', 'constexpr', 'constinit', 'const_cast', 'continue',
        'contract_assert', 'co_await', 'co_return', 'co_yield', 'decltype', 'default', 'delete', 'do', 'double',
        'dynamic_cast', 'else', 'enum', 'explicit', 'export', 'extern', 'false', 'float', 'for', 'friend', 'goto',
        'if', 'inline', 'int', 'long', 'mutable', 'namespace', 'new', 'noexcept', 'not', 'not_eq', 'nullptr',
        'operator', 'or', 'or_eq', 'private', 'protected', 'public', 'register', 'reinterpret_cast', 'requires',
        'return', 'short', 'signed', 'sizeof', 'static', 'static_assert', 'static_cast', 'struct', 'switch',
        'synchronized', 'template', 'this', 'thread_local', 'throw', 'true', 'try', 'typedef', 'typeid', 'typename',
        'union', 'unsigned', 'using', 'virtual', 'void', 'volatile', 'wchar_t', 'while', 'xor', 'xor_eq',
    ];

    /**
     * Reserved words of Ada 2022 (Reference Manual, 2.9), in lower case
     * @var string[]
     */
    public const AdaWords = [
        'abort', 'abs', 'abstract', 'accept', 'access', 'aliased', 'all', 'and', 'array', 'at', 'begin', 'body',
        'case', 'constant', 'declare', 'delay', 'delta', 'digits', 'do', 'else', 'elsif', 'end', 'entry',
        'exception', 'exit', 'for', 'function', 'generic', 'goto', 'if', 'in', 'interface', 'is', 'limited', 'loop',
        'mod', 'new', 'not', 'null', 'of', 'or', 'others', 'out', 'overriding', 'package', 'parallel', 'pragma',
        'private', 'procedure', 'protected', 'raise', 'range', 'record', 'rem', 'renames', 'requeue', 'return',
        'reverse', 'select', 'separate', 'some', 'subtype', 'synchronized', 'tagged', 'task', 'terminate', 'then',
        'type', 'until', 'use', 'when', 'while', 'with', 'xor',
    ];

    /**
     * Languages whose reserved words are rejected while the model is checked: the one of the command that generates
     * code (`php`, `c++`, `ada`), or the ones of `check --lang`. None by default: the CDML language itself has no
     * reserved words of the targets, and a model that is only generated in PHP can use names that Ada does not accept.
     * @var string[]
     */
    private static array $active = [];

    private function __construct()
    {
    }

    /**
     * @param string[] $languages php, c++ and ada, or the single value all
     */
    public static function setActive(array $languages): void
    {
        $languages = array_values(array_unique(array_map('strtolower', $languages)));
        if (in_array('all', $languages, true)) {
            $languages = self::Languages;
        }
        foreach ($languages as $language) {
            if (!in_array($language, self::Languages, true)) {
                throw new \InvalidArgumentException("Unknown language '{$language}'. Expected: " . implode(', ', self::Languages) . " or all");
            }
        }
        self::$active = $languages;
    }

    /**
     * @return string[]
     */
    public static function active(): array
    {
        return self::$active;
    }

    /**
     * Whether the name is a reserved word of the language (PHP and Ada ignore the case, C++ does not)
     */
    public static function isReserved(string $name, string $language): bool
    {
        return match ($language) {
            self::Php => in_array(strtolower($name), self::PhpWords, true),
            self::Cpp => in_array($name, self::CppWords, true),
            self::Ada => in_array(strtolower($name), self::AdaWords, true),
            default => throw new \InvalidArgumentException("Unknown language '{$language}'"),
        };
    }

    public static function isPhpReserved(string $name): bool
    {
        return self::isReserved($name, self::Php);
    }

    /**
     * First name of a type, or of its operations and parameters, or of its literals, that cannot be generated in any
     * of the languages, as the element with the name and the message; null if there is none
     *
     * @param string[] $languages
     * @return array{object, string}|null
     */
    public static function check(EClassifier $type, ?array $languages = null): ?array
    {
        $languages ??= self::$active;
        if (empty($languages)) {
            return null;
        }
        $kind = match (true) {
            $type instanceof EClassType => 'Class',
            $type instanceof EInterfaceType => 'Interface',
            $type instanceof ERecordType => 'Record',
            $type instanceof EEnumType => 'Enumeration',
            default => null,
        };
        if (is_null($kind)) {
            return null;
        }
        // Names of the type, in every language
        if (!empty($languagesOf = self::reservedIn($type->getName(), $languages))) {
            return [$type, self::message($kind, $type->getName(), $languagesOf)];
        }
        // Operations and their parameters (PHP accepts any name)
        if (!$type instanceof EEnumType) {
            foreach ($type->getOperations() as $operation) {
                $where = array_values(array_diff($languages, [self::Php]));
                if (!empty($languagesOf = self::reservedIn($operation->getName(), $where))) {
                    return [$operation, self::message("Operation of '{$type->getName()}'", $operation->getName(), $languagesOf)];
                }
                foreach ($operation->getParameters() as $parameter) {
                    if (!empty($languagesOf = self::reservedIn($parameter->getName(), $where))) {
                        return [$parameter, self::message("Parameter of the operation '{$operation->getName()}'",
                            $parameter->getName(), $languagesOf)];
                    }
                }
            }
        }
        if ($type instanceof EEnumType) {
            foreach ($type->getLiterals() as $literal) {
                $found = [];
                if (in_array(self::Php, $languages, true)
                    && strtolower(PhpHelper::getEnumIdentifier($literal)) === 'class') {
                    $found[] = self::Php;
                }
                if (in_array(self::Ada, $languages, true) && self::isReserved($literal->getName(), self::Ada)) {
                    $found[] = self::Ada;
                }
                if (!empty($found)) {
                    return [$literal, self::message("Literal of the enumeration '{$type->getName()}'",
                        $literal->getName(), $found, in_array(self::Php, $found, true) && count($found) == 1)];
                }
            }
        }
        return null;
    }

    /**
     * Error of each name of the path of a package that is reserved (C++ and Ada; PHP accepts them in a namespace)
     *
     * @param string[] $path
     * @param string[] $languages
     */
    public static function checkPackage(array $path, ?array $languages = null): ?string
    {
        $languages ??= self::$active;
        $where = array_values(array_diff($languages, [self::Php]));
        foreach ($path as $name) {
            if (!empty($languagesOf = self::reservedIn($name, $where))) {
                return self::message("Package name", $name, $languagesOf);
            }
        }
        return null;
    }

    /**
     * @param string[] $languages
     * @return string[] the languages in which the name is reserved
     */
    private static function reservedIn(string $name, array $languages): array
    {
        return array_values(array_filter($languages, fn(string $language) => self::isReserved($name, $language)));
    }

    /**
     * @param string[] $languages
     */
    private static function message(string $what, string $name, array $languages, bool $classConstant = false): string
    {
        $names = ['php' => 'PHP', 'c++' => 'C++', 'ada' => 'Ada'];
        $list = implode(', ', array_map(fn($language) => $names[$language], $languages));
        $list = preg_replace('/, ([^,]+)$/', ' and $1', $list);
        if ($classConstant) {
            return "{$what} '{$name}' cannot be generated in PHP: 'class' cannot be the name of a class constant. Rename it";
        }
        return "{$what} '{$name}' cannot be generated in {$list}: '{$name}' is a reserved word. Rename it";
    }
}
