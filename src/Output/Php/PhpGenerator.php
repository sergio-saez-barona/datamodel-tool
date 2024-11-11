<?php

namespace ItiCps\Idmt\Output\Php;

use ItiCps\Code\Facades\Code;
use ItiCps\Contracts\Config;
use ItiCps\Idmt\Code\Php\PhpSpecification;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Facades\Model;
use ItiCps\Idmt\Output\CodeGenerator;

class PhpGenerator extends CodeGenerator
{

    public function run(Config $config): void
    {
        /** @var PhpSpecification $specification */
        $specification = Model::getSpec();

        $this->preparePackageDirectory($specification->getPackage(), "php");

        Code::setCurrentLanguage("php");
        CodeView::link($this->getOutputDir(), "root");

        $specification->generateCode();
    }

    protected function convertDirectoryName(string $dirname): string
    {
        return ucfirst($dirname);
    }
}