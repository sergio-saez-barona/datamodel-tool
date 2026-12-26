<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Traits;

use Ssaezba\PhpFastCode\Core\Directory;

trait OutputDirectoryTrait
{
    private Directory $rootDir;
    private Directory $outputDir;

    protected function getRootDir(): Directory
    {
        return $this->rootDir;
    }

    protected function getOutputDir(): Directory
    {
        return $this->outputDir;
    }

    /**
     * @param Directory $rootDir
     * @param string $subDir
     * @return void
     */
    public function initOutputDirectory(Directory $rootDir, string $subDir = ""): void
    {
        $this->rootDir = (!empty($subDir)) ? $rootDir->addDirectory($subDir) : $rootDir;
        $this->resetOutputDir();
    }

    protected function addOutputPath(array $path): void
    {
        $this->resetOutputDir();
        foreach ($path as $dirname) {
            $dirname = $this->convertDirectoryName($dirname);
            $this->addOutputDirectory($dirname);
        }
    }

    protected function addOutputDirectory(string $subDir): void
    {
        /** @var Directory|null $place */
        $place = $this->outputDir->getPlace($subDir, true);
        if (is_null($place)) {
            $this->outputDir = $this->outputDir->addDirectory($subDir);
        } else {
            $this->outputDir = $place;
        }
    }

    protected function resetOutputDir(): void
    {
        $this->outputDir = $this->rootDir;
    }

    abstract protected function convertDirectoryName(string $dirname): string;

}