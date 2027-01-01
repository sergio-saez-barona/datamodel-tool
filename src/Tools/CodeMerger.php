<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tools;

/**
 * Common part of the mergers of generated code (C++, Ada): a plan of actions per file, computed without
 * changing anything, and its application. The actions and the signature are the ones of PhpMerger
 */
abstract class CodeMerger
{
    public const Signature = PhpMerger::Signature;

    /**
     * Computes what has to be done, without changing anything
     *
     * @return array<string, array{action: string, content: ?string, message: string}> indexed by the path
     *     of the file relative to the target directory
     */
    abstract public function plan(string $generatedDir, string $targetDir): array;

    /** Name of the tool, for the help */
    abstract public function getName(): string;

    /** Description of the rules, for the help */
    abstract public function getRules(): string;

    /**
     * Applies a plan computed by plan(). Each file is written to a temporary file and renamed
     *
     * @param array<string, array{action: string, content: ?string, message: string}> $plan
     */
    public function apply(array $plan, string $targetDir): void
    {
        foreach ($plan as $name => $step) {
            $file = "{$targetDir}/{$name}";
            switch ($step['action']) {
                case PhpMerger::Write:
                case PhpMerger::Merge:
                case PhpMerger::Add:
                    if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0777, true)) {
                        throw new \RuntimeException("could not create the directory of {$file}");
                    }
                    $temporary = $file . '.tmp' . getmypid();
                    if (file_put_contents($temporary, $step['content']) === false || !rename($temporary, $file)) {
                        @unlink($temporary);
                        throw new \RuntimeException("could not write {$file}");
                    }
                    break;
                case PhpMerger::Delete:
                    if (!unlink($file)) {
                        throw new \RuntimeException("could not delete {$file}");
                    }
                    break;
            }
        }
    }

    public static function isGenerated(string $code): bool
    {
        return str_contains($code, self::Signature);
    }

    /**
     * Step for a generated file: added if new, replaced if it changed, kept if equal. An existing file that
     * is not generated is never replaced
     */
    protected static function generatedStep(string $name, string $newCode, ?string $existingPath): array
    {
        if (is_null($existingPath)) {
            return ['action' => PhpMerger::Add, 'content' => $newCode, 'message' => "new file"];
        }
        $oldCode = file_get_contents($existingPath);
        if (!self::isGenerated($oldCode)) {
            throw new \RuntimeException("{$name}: the existing file is not generated (no '" . self::Signature .
                "'): it would be replaced by generated code. Rename it or move its code to an operations file");
        }
        return $oldCode === $newCode
            ? ['action' => PhpMerger::Keep, 'content' => null, 'message' => "unchanged"]
            : ['action' => PhpMerger::Write, 'content' => $newCode, 'message' => "regenerated"];
    }

    /**
     * Step for a file of the target that is not generated any more
     */
    protected static function leftoverStep(string $path): array
    {
        return self::isGenerated(file_get_contents($path))
            ? ['action' => PhpMerger::Delete, 'content' => null, 'message' => "no longer generated"]
            : ['action' => PhpMerger::Keep, 'content' => null, 'message' => "hand-written"];
    }

    /** @return array<string, string> the files of the directory with the extensions, by name */
    protected static function files(string $dir, array $extensions): array
    {
        $files = [];
        foreach ($extensions as $extension) {
            foreach (glob(rtrim($dir, '/') . "/*.{$extension}") ?: [] as $path) {
                if (is_file($path)) {
                    $files[basename($path)] = $path;
                }
            }
        }
        ksort($files);
        return $files;
    }
}
