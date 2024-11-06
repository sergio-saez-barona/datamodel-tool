<?php

namespace ItiCps\Idmt\Traits;

use ItiCps\Code\Core\Directory;

trait OutputDirectoryTrait
{
    protected Directory $rootDir;
    protected Directory $outputDir;

    /**
     * @param Directory $rootDir
     * @param string $subDir
     * @return void
     */
    public function initOutputDirectory(Directory $rootDir, string $subDir= ""): void
    {
        $this->rootDir = (!empty($subDir)) ? $rootDir->addDirectory($subDir) : $rootDir;
        $this->resetOutputDir();
    }

    public function getRootDir(): Directory
    {
        return $this->rootDir;
    }

    public function getOutputDir(): Directory
    {
        return $this->outputDir;
    }

    public function addOutputDirectory(string $subDir): void
    {
        /** @var Directory|null $place */
        $place = $this->outputDir->getPlace($subDir, true);
        if (is_null($place)) {
            $this->outputDir = $this->outputDir->addDirectory($subDir);
        } else {
            $this->outputDir = $place;
        }
    }

    public function resetOutputDir(): void
    {
        $this->outputDir = $this->rootDir;
    }

}