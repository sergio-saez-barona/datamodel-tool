<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Output;

use Ssaezba\PhpFastCode\Facades\Code;
use Ssaezba\AppSupport\Contracts\Config;
use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Code\Php\PhpSpecification;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Facades\Model;
use Ssaezba\DataModel\Output\CodeGenerator;

class PhpGenerator extends CodeGenerator
{

    public function run(Config $config): void
    {
        PhpHelper::setFinalAccessors($config->get("final-accessors", true));

        /** @var PhpSpecification $specification */
        $specification = Model::getSpec();

        $this->preparePackageDirectory($specification->getPackage(), true);

        Code::setCurrentLanguage("php");
        CodeView::link($this->getOutputDir(), "root");

        $specification->generateCode();
    }

    protected function convertDirectoryName(string $dirname): string
    {
        return ucfirst($dirname);
    }
}