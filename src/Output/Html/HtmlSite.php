<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Output\Html;

use Ssaezba\ParserSupport\TokenBase;

/**
 * Set of HTML pages that show CDML files exactly as they are written, with syntax highlighting. Every use of a type
 * is a link to the place where the type is declared, in the same page or in the page of an imported file.
 *
 * The files that the given ones import (directly or indirectly) also get a page, so all the links work.
 */
class HtmlSite
{
    public const StyleSheet = "cdml.css";
    public const IndexPage = "index.html";

    /** @var array<string, CdmlSource> Real path of a file => the file */
    private array $sources = [];

    /** @var string[] Real paths of the files given by the user, in order */
    private array $mainFiles = [];

    /** @var array<string, string> Real path => name of its page */
    private array $pages = [];

    /**
     * @param array<string, string> $implicitImports Alias => file name of the imports of every file
     *        (configuration `cdml.imports`)
     * @param bool $lineNumbers Show the number of each line, in a column that is not part of the text
     * @param string|null $styleSheet CSS file to use instead of the default style sheet
     */
    public function __construct(
        private readonly array $implicitImports = [],
        private readonly bool $lineNumbers = false,
        private readonly ?string $styleSheet = null
    ) {
        if (!is_null($styleSheet) && !is_file($styleSheet)) {
            throw new \InvalidArgumentException("Style sheet '{$styleSheet}' cannot be found.");
        }
    }

    /**
     * Adds a file, and the files that it imports, to the site
     *
     * @throws \Exception If a file cannot be read
     */
    public function addFile(string $filename): void
    {
        $path = $this->load($filename);
        if (!in_array($path, $this->mainFiles, true)) {
            $this->mainFiles[] = $path;
        }
    }

    /**
     * @return string[] Names of the pages, by file name
     */
    public function getPages(): array
    {
        return $this->pages;
    }

    /**
     * Writes the pages, the style sheet and the index
     */
    public function write(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new \Exception("Directory '{$directory}' cannot be created.");
        }
        foreach ($this->sources as $path => $source) {
            file_put_contents("{$directory}/{$this->pages[$path]}", $this->renderPage($path, $source));
        }
        file_put_contents("{$directory}/" . self::StyleSheet,
            is_null($this->styleSheet) ? self::styleSheet() : file_get_contents($this->styleSheet));
        file_put_contents("{$directory}/" . self::IndexPage, $this->renderIndex());
    }

    /**
     * Loads a file and, recursively, its imports
     */
    private function load(string $filename): string
    {
        $path = stream_resolve_include_path($filename);
        if ($path === false) {
            throw new \Exception("File '{$filename}' cannot be found.");
        }
        $path = realpath($path);
        if (!isset($this->sources[$path])) {
            $source = new CdmlSource($path);
            $this->sources[$path] = $source;
            $this->pages[$path] = $this->pageName($path);
            foreach ($this->importsOf($source) as $import) {
                try {
                    $this->load($this->locate($import, $path) ?? $import);
                } catch (\Exception) {
                    // An import that cannot be found is shown, without links
                }
            }
        }
        return $path;
    }

    /**
     * @return array<string, string> Alias => file name of the imports of the file, the implicit ones included
     */
    private function importsOf(CdmlSource $source): array
    {
        return $source->getImports() + $this->implicitImports;
    }

    /**
     * Real path of the file that an alias of the file imports
     */
    private function resolveAlias(CdmlSource $source, string $alias): ?string
    {
        $filename = $this->importsOf($source)[$alias] ?? null;
        return is_null($filename) ? null : $this->locate($filename, $source->getPath());
    }

    /**
     * Real path of an imported file: the tool looks for it in the include path, and here it is also looked for
     * next to the file that imports it
     */
    private function locate(string $filename, string $importer): ?string
    {
        $path = stream_resolve_include_path($filename);
        if ($path === false && is_file($candidate = dirname($importer) . "/" . $filename)) {
            $path = $candidate;
        }
        return $path === false ? null : realpath($path);
    }

    private function pageName(string $path): string
    {
        $name = basename($path) . ".html";
        $candidate = $name;
        for ($i = 2; in_array($candidate, $this->pages, true); $i++) {
            $candidate = basename($path) . "-{$i}.html";
        }
        return $candidate;
    }

    /**
     * Link to the declaration of a type
     *
     * @return array{href: string, title: string}|null
     */
    private function linkTo(string $fromPath, string $toPath, string $name): ?array
    {
        $kind = ($this->sources[$toPath] ?? null)?->getDeclarations()[$name] ?? null;
        if (is_null($kind)) {
            return null;
        }
        $href = ($toPath === $fromPath ? "" : $this->pages[$toPath]) . "#" . $name;
        return ["href" => $href, "title" => "{$kind} {$name} (" . basename($toPath) . ")"];
    }

    /**
     * Link of a name that is not qualified: a type of the file or of an implicitly imported file
     */
    private function linkToPlainName(string $path, CdmlSource $source, string $name): ?array
    {
        if (!is_null($link = $this->linkTo($path, $path, $name))) {
            return $link;
        }
        foreach (array_keys($this->implicitImports) as $alias) {
            $target = $this->resolveAlias($source, $alias);
            if (!is_null($target) && !is_null($link = $this->linkTo($path, $target, $name))) {
                return $link;
            }
        }
        return null;
    }

    private function renderPage(string $path, CdmlSource $source): string
    {
        $title = self::escape(basename($path));
        $body = $this->renderTokens($path, $source);
        return "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n<title>{$title}</title>\n" .
            "<link rel=\"stylesheet\" href=\"" . self::StyleSheet . "\">\n</head>\n<body>\n" .
            "<p class=\"cdml-nav\"><a href=\"" . self::IndexPage . "\">Index</a> &middot; {$title}</p>\n" .
            "<div class=\"cdml-source\">\n" . $this->renderLineNumbers($source) .
            "<pre class=\"cdml\">{$body}</pre>\n</div>\n</body>\n</html>\n";
    }

    /**
     * Column with the number of each line: a separate element, so selecting or copying the text does not take it
     */
    private function renderLineNumbers(CdmlSource $source): string
    {
        if (!$this->lineNumbers) {
            return "";
        }
        $text = implode("", array_column($source->getTokens(), "text"));
        $count = substr_count($text, "\n") + (($text === "" || str_ends_with($text, "\n")) ? 0 : 1);
        return "<pre class=\"cdml-numbers\" aria-hidden=\"true\">" .
            implode("\n", range(1, max($count, 1))) . "</pre>\n";
    }

    private function renderTokens(string $path, CdmlSource $source): string
    {
        $html = "";
        $anchored = [];
        $tokens = $source->getTokens();
        foreach ($tokens as $i => $token) {
            $text = self::escape($token['text']);
            $html .= match ($token['type']) {
                TokenBase::LINE_COMMENT, TokenBase::BLOCK_COMMENT => self::span(
                    str_starts_with($token['text'], "/**") || str_starts_with($token['text'], "//*")
                        ? "cdml-doc" : "cdml-comment", $text),
                TokenBase::STRING => self::span("cdml-string", $text),
                TokenBase::INTEGER, TokenBase::DECIMAL => self::span("cdml-number", $text),
                TokenBase::SYMBOL => self::span("cdml-symbol", $text),
                TokenBase::IDENT => $this->renderIdentifier($path, $source, $i, $anchored),
                default => $text,
            };
        }
        return $html;
    }

    /**
     * @param string[] $anchored Names of the types whose declaration already has its anchor
     */
    private function renderIdentifier(string $path, CdmlSource $source, int $index, array &$anchored): string
    {
        $name = $source->getTokens()[$index]['text'];
        $text = self::escape($name);
        if ($source->isKeyword($index) && is_null($source->getDeclaredKind($index))) {
            return self::span("cdml-keyword", $text);
        }
        $before = $source->neighbour($index, -1);
        $after = $source->neighbour($index, 1);
        if (!is_null($kind = $source->getDeclaredKind($index))) {
            $id = in_array($name, $anchored, true) ? "" : " id=\"" . self::escape($name) . "\"";
            $anchored[] = $name;
            return "<span class=\"cdml-declaration cdml-{$kind}\"{$id}>{$text}</span>";
        }
        if ($after === "::") {
            // Alias of an import (or of an extension)
            return self::span("cdml-alias", $text);
        }
        if ($before === "::") {
            $alias = $source->neighbour($index, -2);
            $target = is_null($alias) ? null : $this->resolveAlias($source, $alias);
            $link = is_null($target) ? null : $this->linkTo($path, $target, $name);
            return is_null($link) ? self::span("cdml-detail", $text) : self::link($link, $text);
        }
        // A name followed by one of these is the name of a member, not a type
        if ($before !== "." && !in_array($after, [":", "->", "=>", "as", "("], true)
            && !is_null($link = $this->linkToPlainName($path, $source, $name))) {
            return self::link($link, $text);
        }
        return $text;
    }

    private function renderIndex(): string
    {
        $items = "";
        foreach ($this->sources as $path => $source) {
            $class = in_array($path, $this->mainFiles, true) ? "cdml-main" : "cdml-imported";
            $types = implode(", ", array_map(self::escape(...), array_keys($source->getDeclarations())));
            $items .= "<li class=\"{$class}\"><a href=\"{$this->pages[$path]}\">" . self::escape(basename($path)) .
                "</a>" . ($types === "" ? "" : ": {$types}") . "</li>\n";
        }
        return "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n<title>CDML files</title>\n" .
            "<link rel=\"stylesheet\" href=\"" . self::StyleSheet . "\">\n</head>\n<body>\n" .
            "<h1>CDML files</h1>\n<ul>\n{$items}</ul>\n</body>\n</html>\n";
    }

    private static function span(string $class, string $escapedText): string
    {
        return "<span class=\"{$class}\">{$escapedText}</span>";
    }

    /**
     * @param array{href: string, title: string} $link
     */
    private static function link(array $link, string $escapedText): string
    {
        return "<a class=\"cdml-type\" href=\"" . self::escape($link["href"]) . "\" title=\"" .
            self::escape($link["title"]) . "\">{$escapedText}</a>";
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    }

    private static function styleSheet(): string
    {
        return <<<'CSS'
body { font-family: sans-serif; margin: 1em 2em; }
pre.cdml, pre.cdml-numbers { font-family: monospace; line-height: 1.35; tab-size: 4; margin: 0; }
.cdml-source { display: flex; align-items: flex-start; }
pre.cdml-numbers { color: #999; text-align: right; padding-right: 1em; margin-right: 1em; border-right: 1px solid #ddd; user-select: none; }
pre.cdml { flex: 1; overflow-x: auto; }
.cdml-nav { color: #666; }
.cdml-keyword { color: #00509e; font-weight: bold; }
.cdml-string { color: #a31515; }
.cdml-number { color: #098658; }
.cdml-symbol { color: #555; }
.cdml-comment { color: #6a737d; font-style: italic; }
.cdml-doc { color: #3f7f3f; font-style: italic; }
.cdml-alias { color: #795e26; }
.cdml-detail { color: #795e26; }
.cdml-declaration { color: #267f99; font-weight: bold; }
a.cdml-type { color: #267f99; text-decoration: none; }
a.cdml-type:hover { text-decoration: underline; }
:target { background: #fff3b0; }
.cdml-imported { color: #666; }

CSS;
    }
}
