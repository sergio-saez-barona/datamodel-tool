<?php

namespace ItiCps\Idmt\Output;

use ItiCps\Code\Facades\Code;
use ItiCps\Contracts\Config;
use ItiCps\Idmt\Code\Ada\AdaHelper;
use ItiCps\Idmt\Code\Ada\AdaSpecification;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Facades\Model;
use ItiCps\Idmt\Output\CodeGenerator;

class AdaGenerator extends CodeGenerator
{

    public function run(Config $config): void
    {
        /** @var AdaSpecification $specification */
        $specification = Model::getSpec();

        $this->preparePackageDirectory($specification->getPackage(), false);

        Code::setCurrentLanguage("ada");
        CodeView::link($this->getOutputDir(), "root");

        // Configure Ada generation options
        AdaHelper::setSplitPackages($config->get("split-packages", true));

        $specification->generateCode();
    }

    protected function convertDirectoryName(string $dirname): string
    {
        return $dirname;
    }
}
