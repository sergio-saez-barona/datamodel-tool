<?php

namespace Ssaezba\DataModel\Contracts;

use Ssaezba\DataModel\Model\ESpecification;

interface ModelInterface
{
    public function getSpec() : ESpecification;

    public function setSpec(ESpecification $spec): void;

    public function getRootModel(string $moduleName): ESpecification;

}