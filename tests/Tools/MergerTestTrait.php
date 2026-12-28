<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Tests\Tools;

/**
 * Temporary directories with files for the tests of the mergers
 */
trait MergerTestTrait
{
    private array $directories = [];

    /** @param array<string, string> $files contents by relative path */
    private function directory(array $files): string
    {
        $dir = sys_get_temp_dir() . "/merger-" . uniqid();
        foreach ($files as $name => $content) {
            @mkdir(dirname("{$dir}/{$name}"), 0777, true);
            file_put_contents("{$dir}/{$name}", $content);
        }
        @mkdir($dir, 0777, true);
        $this->directories[] = $dir;
        return $dir;
    }

    protected function tearDown(): void
    {
        foreach ($this->directories as $dir) {
            exec("rm -rf " . escapeshellarg($dir));
        }
    }

    private function actions(array $plan): array
    {
        return array_map(fn($step) => $step['action'], $plan);
    }
}
