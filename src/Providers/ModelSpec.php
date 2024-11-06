<?php

namespace ItiCps\Idmt\Providers;


class ModelSpec implements ModelInterface
{
    private ExtensionSpec $spec;

    /**
     * @param ExtensionSpec $spec
     */
    public function __construct(ExtensionSpec $spec)
    {
        $this->spec = $spec;
    }

    public function getSpec(): ExtensionSpec
    {
        return $this->spec;
    }

    public function getRootModel(string $moduleName): ExtensionSpec
    {
        $model = $this->spec;

        // TODO: Añadir el código correspondiente si hubiera inclusión de otros paquetes

        return $model;
    }

}