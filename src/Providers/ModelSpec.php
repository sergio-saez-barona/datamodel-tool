<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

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