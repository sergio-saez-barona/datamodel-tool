<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Output;

use Ssaezba\AppSupport\Contracts\Config;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Traits\OutputDirectoryTrait;

abstract class CodeGenerator
{
    use OutputDirectoryTrait;

    protected function preparePackageDirectory(EPackage $package, bool $hierarchical = true): void
    {
        $path = ($hierarchical) ? $package->getParents() : [];
        $path[] = $package->getName();

        $this->addOutputPath($path);
    }

    abstract public function run(Config $config): void;

}