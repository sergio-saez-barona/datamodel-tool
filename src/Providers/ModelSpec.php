<?php

namespace ItiCps\Idmt\Providers;

use ItiCps\Idmt\Contracts\ModelInterface;
use ItiCps\Idmt\Model\ESpecification;

class ModelSpec implements ModelInterface
{
    private ESpecification $spec;

    /**
     * @param ESpecification $spec
     */
    public function __construct(ESpecification $spec)
    {
        $this->spec = $spec;
    }

    public function getSpec(): ESpecification
    {
        return $this->spec;
    }

    public function getRootModel(string $moduleName): ESpecification
    {
        $model = $this->spec;

        // TODO: Añadir el código correspondiente si hubiera inclusión de otros paquetes

        return $model;
    }

}