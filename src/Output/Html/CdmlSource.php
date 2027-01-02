<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Output\Html;

use Ssaezba\DataModel\Input\CdmlScanner;
use Ssaezba\DataModel\Input\Keywords;
use Ssaezba\ParserSupport\TokenBase;

/**
 * A CDML file as a sequence of tokens that keeps every character of the text, the comments and the whitespace
 * included: the concatenation of the texts of the tokens is the file.
 *
 * The file is only scanned, not parsed, so a file with syntax errors can still be shown. It knows the
 * `import`s of the file and the types it declares.
 */
class CdmlSource
{
    public const DeclarationKeywords = ["class", "interface", "record", "enum", "type"];

    /** @var string[] Keywords of the language */
    private static ?array $keywords = null;

    /** @var array<int, array{type: int, text: string}> All the tokens, in order */
    private array $tokens = [];

    /** @var int[] Indexes in `$tokens` of the tokens that are not whitespace or comments */
    private array $significant = [];

    /** @var array<string, string> Import alias => file name, as written in the `import` */
    private array $imports = [];

    /** @var array<string, string> Name of a declared type => keyword that declares it (class, record...) */
    private array $declarations = [];

    /** @var array<int, string> Index of the token => kind of the type it declares */
    private array $declarationTokens = [];

    /**
     * @param string $path Path of the file
     * @throws \Exception If the file cannot be read
     */
    public function __construct(private readonly string $path)
    {
        $this->scan();
        $this->analyse();
    }

    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @return array<int, array{type: int, text: string}>
     */
    public function getTokens(): array
    {
        return $this->tokens;
    }

    /**
     * @return array<string, string> Import alias => file name
     */
    public function getImports(): array
    {
        return $this->imports;
    }

    /**
     * @return array<string, string> Name => keyword of each type declared in the file
     */
    public function getDeclarations(): array
    {
        return $this->declarations;
    }

    /**
     * Kind (class, interface, record, enum or type) of the type that a token declares
     */
    public function getDeclaredKind(int $index): ?string
    {
        return $this->declarationTokens[$index] ?? null;
    }

    public function isKeyword(int $index): bool
    {
        $token = $this->tokens[$index];
        return $token['type'] === TokenBase::IDENT && in_array($token['text'], self::keywords(), true);
    }

    /**
     * Text of the significant token `$offset` positions after (or before, if negative) the token `$index`
     *
     * @return string|null Null if there is no such token
     */
    public function neighbour(int $index, int $offset): ?string
    {
        $position = array_search($index, $this->significant, true);
        if ($position === false) {
            return null;
        }
        $other = $this->significant[$position + $offset] ?? null;
        return is_null($other) ? null : $this->tokens[$other]['text'];
    }

    /**
     * @return string[]
     */
    private static function keywords(): array
    {
        return self::$keywords ??= array_values((new \ReflectionClass(Keywords::class))->getConstants());
    }

    private function scan(): void
    {
        $path = stream_resolve_include_path($this->path);
        if ($path === false || ($source = @file_get_contents($path)) === false) {
            throw new \Exception("File '{$this->path}' cannot be read.");
        }
        $scanner = new CdmlScanner();
        $scanner->setStoreEverything(true);
        $stream = $scanner->scanString($source);
        // Tokens that are not stored (whitespace, comments) are the ones this class needs
        $stream->setIgnoreNotStored(false);
        $lines = preg_split('/(?<=\n)/', $source, -1, PREG_SPLIT_NO_EMPTY);
        $lineStart = [0];
        foreach ($lines as $line) {
            $lineStart[] = end($lineStart) + strlen($line);
        }
        // The text of each token is what lies between its position and the position of the next token, because the
        // value of a token is not always its text (strings lose the quotes, numbers are converted)
        $positions = [];
        while (($token = $stream->current())->type !== TokenBase::EOF) {
            $positions[] = [$token->type, ($lineStart[$token->line - 1] ?? strlen($source)) + $token->column - 1];
            $stream->next();
        }
        $count = count($positions);
        $start = $positions[0][1] ?? 0;
        if ($start > 0) {
            $this->tokens[] = ['type' => TokenBase::WHITESPACE, 'text' => substr($source, 0, $start)];
        }
        foreach ($positions as $i => [$type, $from]) {
            $to = $i + 1 < $count ? $positions[$i + 1][1] : strlen($source);
            $this->tokens[] = ['type' => $type, 'text' => substr($source, $from, $to - $from)];
        }
    }

    private function analyse(): void
    {
        foreach ($this->tokens as $i => $token) {
            if (!in_array($token['type'], [TokenBase::WHITESPACE, TokenBase::EOL,
                TokenBase::LINE_COMMENT, TokenBase::BLOCK_COMMENT], true)) {
                $this->significant[] = $i;
            }
        }
        foreach ($this->significant as $position => $i) {
            $text = $this->tokens[$i]['text'];
            $type = $this->tokens[$i]['type'];
            if ($type !== TokenBase::IDENT) {
                continue;
            }
            $next = fn(int $offset): ?array => isset($this->significant[$position + $offset])
                ? $this->tokens[$this->significant[$position + $offset]] : null;
            if ($text === "import" && ($file = $next(1)) && $file['type'] === TokenBase::STRING
                && ($as = $next(2)) && $as['text'] === "as" && ($alias = $next(3))
                && $alias['type'] === TokenBase::IDENT) {
                $this->imports[$alias['text']] = trim($file['text'], '"');
            } elseif (in_array($text, self::DeclarationKeywords, true) && ($name = $next(1))
                && $name['type'] === TokenBase::IDENT) {
                $this->declarations[$name['text']] ??= $text;
                $this->declarationTokens[$this->significant[$position + 1]] = $text;
            }
        }
    }
}
