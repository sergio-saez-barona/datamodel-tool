<?php

namespace Ssaezba\DataModel\Output;

use Ssaezba\AppSupport\Contracts\Config;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Traits\OutputDirectoryTrait;

abstract class CodeGenerator
{
    use OutputDirectoryTrait;

    /**
     * IdmlCode constructor.
     */
    public function __construct()
    {
        \Ssaezba\AppSupport\Support\Facades\Config::load("code");
    }

    protected function preparePackageDirectory(EPackage $package, bool $hierarchical = true): void
    {
        $path = ($hierarchical) ? $package->getParents() : [];
        $path[] = $package->getName();

        $this->addOutputPath($path);
    }

    abstract public function run(Config $config): void;

}