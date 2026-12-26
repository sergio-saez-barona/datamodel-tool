<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Output;

use Ssaezba\PhpFastCode\Facades\Code;
use Ssaezba\AppSupport\Contracts\Config;
use Ssaezba\DataModel\Code\Cpp\CppSpecification;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Facades\Model;
use Ssaezba\DataModel\Output\CodeGenerator;

class CppGenerator extends CodeGenerator
{

    public function run(Config $config): void
    {
        /** @var CppSpecification $specification */
        $specification = Model::getSpec();

        $this->preparePackageDirectory($specification->getPackage(), false);

        Code::setCurrentLanguage("c++");
        CodeView::link($this->getOutputDir(), "root");

        $specification->generateCode();
    }

    protected function convertDirectoryName(string $dirname): string
    {
        return $dirname;
    }
}
