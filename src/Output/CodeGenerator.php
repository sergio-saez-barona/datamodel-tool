<?php

namespace ItiCps\Idmt\Output;

use ItiCps\Idmt\Model\EPackage;
use ItiCps\Idmt\Traits\OutputDirectoryTrait;
use ItiCps\Code\Core\Directory;
use ItiCps\Contracts\Config;
use ItiCps\Utilities\Str;

abstract class CodeGenerator
{
    use OutputDirectoryTrait;

    /**
     * IdmlCode constructor.
     */
    public function __construct()
    {
        \ItiCps\Support\Facades\Config::load("code");
    }

    /**
     * IdmlCode constructor.
     */
    public function setRootDirectory(Directory $rootDir, string $subDir = ""): void
    {
        $this->initOutputDirectory($rootDir, $subDir);
    }

    protected function prepareOutputDirectory(EPackage $packageSpec): void
    {
        // Add hierarchical directories
        $path = $packageSpec->getParents();
        $path[] = $packageSpec->getName();

        $this->addOutputPath($path);
    }

    protected function addOutputPath(array $path): void
    {
        $this->resetOutputDir();
        foreach ($path as $dirname) {
            $dirname = $this->convertDirectoryName($dirname);
            $this->addOutputDirectory($dirname);
        }
    }

    abstract protected function convertDirectoryName(string $dirname): string;
    abstract public function run(Config $config);

}