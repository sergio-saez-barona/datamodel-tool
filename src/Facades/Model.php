<?php

namespace ItiCps\Idmt\Facades;

use ItiCps\Idmt\Model\ESpecification;
use ItiCps\Idmt\Contracts\ModelInterface;
use ItiCps\Support\Facades\Facade;

/**
 * Class Model
 * @method static getSpec() : ESpecification
 * @method static getRootModel(string $moduleName): ESpecification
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