<?php

namespace ItiCps\Idmt\Support\Facades;

use ItiCps\Idmt\Model\ExtensionSpec;
use ItiCps\Idmt\Contracts\ModelInterface;
use ItiCps\Support\Facades\Facade;

/**
 * Class Model
 * @method static getSpec() : ExtensionSpec
 * @method static getRootModel(string $moduleName): ExtensionSpec
 */
class Model extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return ModelInterface::class;
    }

}