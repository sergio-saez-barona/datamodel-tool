<?php

namespace ItiCps\Idmt\Contracts;

use ItiCps\Idmt\Model\ESpecification;

interface ModelInterface
{
    public function getSpec() : ESpecification;

    public function getRootModel(string $moduleName): ESpecification;

}