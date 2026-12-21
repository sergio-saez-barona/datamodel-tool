<?php

namespace Ssaezba\DataModel\Facades;

use Ssaezba\DataModel\Model\ESpecification;
use Ssaezba\DataModel\Contracts\ModelInterface;
use Ssaezba\AppSupport\Support\Facades\Facade;

/**
 * Class Model
 * @method static ESpecification getSpec()
 * @method static void setSpec(ESpecification $specification)
 * @method static ESpecification getRootModel(string $moduleName)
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