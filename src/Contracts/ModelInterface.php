<?php

namespace ItiCps\Idmt\Contracts;

use ItiCps\Idmt\Model\ExtensionSpec;

interface ModelInterface
{
    public function getSpec() : ExtensionSpec;

    public function getRootModel(string $moduleName): ExtensionSpec;

}