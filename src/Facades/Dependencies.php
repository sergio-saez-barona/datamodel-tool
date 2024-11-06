<?php

namespace ItiCps\Idmt\Support\Facades;

use ItiCps\Idmt\Model\ExternalReference;
use ItiCps\Idmt\Model\MemberType;
use ItiCps\Idmt\Contracts\DependenciesInterface;
use ItiCps\Support\Facades\Facade;

/**
 * Class Dependencies
 * @method static addUsedType(MemberType $type): void;
 * @method static addExternalType(ExternalReference $externalReference): void
 * @method static getUsedImports() : array
 * @method static clearUsedImports(): void;
 */
class Dependencies extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return DependenciesInterface::class;
    }

}