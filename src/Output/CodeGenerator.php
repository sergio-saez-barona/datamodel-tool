<?php

namespace ItiCps\Idmt\Output;

use ItiCps\Idmt\Model\PackageSpec;
use ItiCps\Idmt\Traits\OutputDirectoryTrait;
use ItiCps\Code\Core\Directory;
use ItiCps\Contracts\Config;
use ItiCps\Utilities\Str;

abstract class CodeGenerator
{
    use OutputDirectoryTrait;

    /**
     * IdmlCode constructor.
     * @param Directory $rootDir
     * @param string $subDir
     */
    public function __construct(Directory $rootDir, string $subDir = "")
    {
        \ItiCps\Support\Facades\Config::load("code");

        $this->initOutputDirectory($rootDir, $subDir);
    }

    protected function prepareOutputDirectory(PackageSpec $packageSpec): void
    {
        // Add hierarchical directories
        $path = $packageSpec->getParentPackages();
        $path[] = $packageSpec->getPackageName();

        $this->addOutputPath($path);
    }

    protected function addOutputPath(array $path): void
    {
        $this->resetOutputDir();
        foreach ($path as $dirname) {
            $dirname = Str::capsCase2Slug($dirname);
            $this->addOutputDirectory($dirname);
        }
    }

    abstract public function run(Config $config);

}