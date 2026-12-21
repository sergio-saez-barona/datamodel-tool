<?php

namespace Ssaezba\DataModel\Providers;

use Ssaezba\DataModel\Contracts\ModelInterface;
use Ssaezba\DataModel\Model\ESpecification;

class ModelSpec implements ModelInterface
{
    private ?ESpecification $spec = null;

    public function getSpec(): ESpecification
    {
        return $this->spec;
    }

    public function setSpec(ESpecification $spec): void
    {
        $this->spec = $spec;
    }

    public function getRootModel(string $moduleName): ESpecification
    {
        $spec = $this->spec;

        // TODO: Añadir el código correspondiente si hubiera inclusión de otros paquetes

        return $spec;
    }

}