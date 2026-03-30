<?php

namespace ItiCps\Idmt\Output\Cpp;

use ItiCps\Code\Facades\Code;
use ItiCps\Contracts\Config;
use ItiCps\Idmt\Code\Cpp\CppSpecification;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Facades\Model;
use ItiCps\Idmt\Output\CodeGenerator;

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
