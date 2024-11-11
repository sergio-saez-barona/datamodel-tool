<?php

namespace ItiCps\Idmt\Output;

use ItiCps\Contracts\Config;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Idmt\Traits\OutputDirectoryTrait;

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

    protected function preparePackageDirectory(EPackage $package, bool $hierarchical = true): void
    {
        $path = ($hierarchical) ? $package->getParents() : [];
        $path[] = $package->getName();

        $this->addOutputPath($path);
    }

    abstract public function run(Config $config): void;

}