<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tools;

/**
 * Command line of cdt-merge-cpp and cdt-merge-ada: merges generated code into a directory with
 * hand-written code. The same options and output as cdt-merge-php
 */
final class MergeCodeCli
{
    /** @var resource */
    private $out;
    /** @var resource */
    private $err;

    public function __construct(private readonly CodeMerger $merger, $out = null, $err = null)
    {
        $this->out = $out ?? STDOUT;
        $this->err = $err ?? STDERR;
    }

    public function getUsage(): string
    {
        $name = $this->merger->getName();
        return "{$name} - merge generated code into a directory with hand-written code.\n\n" .
            "Usage:\n    {$name} [--dry-run] <generated-dir> <target-dir>\n\n" .
            $this->merger->getRules() . "\n\n" .
            "Nothing is written until all the files have been processed without errors.\n\n" .
            "Options:\n    --dry-run    show what would change, without writing anything\n" .
            "    -h, --help   show this help and exit";
    }

    /**
     * @param string[] $args the arguments of the command line, without the name of the program
     * @return int the exit code
     */
    public function run(array $args): int
    {
        $dryRun = false;
        $dirs = [];
        foreach ($args as $arg) {
            if ($arg === '--dry-run') {
                $dryRun = true;
            } elseif ($arg === '-h' || $arg === '--help') {
                fwrite($this->out, $this->getUsage() . "\n");
                return 0;
            } elseif (str_starts_with($arg, '-')) {
                fwrite($this->err, "error: unknown option {$arg} (see --help)\n");
                return 1;
            } else {
                $dirs[] = rtrim($arg, '/');
            }
        }
        if (count($dirs) !== 2) {
            fwrite($this->err, "error: two directories are expected (see --help)\n");
            return 1;
        }
        [$generated, $target] = $dirs;
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                fwrite($this->err, "error: {$dir} is not a directory\n");
                return 1;
            }
        }
        try {
            $plan = $this->merger->plan($generated, $target);
            $prefix = $dryRun ? '(dry run) ' : '';
            $counts = [];
            foreach ($plan as $name => $step) {
                $counts[$step['action']] = ($counts[$step['action']] ?? 0) + 1;
                if ($step['action'] !== PhpMerger::Keep || str_starts_with($step['message'], 'WARNING')) {
                    fwrite($this->out, sprintf("%s%-7s %s: %s\n", $prefix, $step['action'], $name, $step['message']));
                }
            }
            $dryRun || $this->merger->apply($plan, $target);
            ksort($counts);
            fwrite($this->out, $prefix . implode(', ', array_map(fn($a, $n) => "{$n} {$a}", array_keys($counts), $counts)) . "\n");
        } catch (\RuntimeException $error) {
            fwrite($this->err, "error: " . $error->getMessage() . "\n");
            return 1;
        }
        return 0;
    }
}
