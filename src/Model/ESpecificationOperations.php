<?php

/**
 * @file ESpecificationOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     ESpecification EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Input\CdmlParser;
use Ssaezba\ParserSupport\ParserNode;

trait ESpecificationOperations
{

    /* Operations */

    /**
     * Operation importTypesFrom
     */
    function importTypesFrom(ParserNode $node, string $packageAlias): void
    {
        $package = $this->findInLoadedPackages($packageAlias);
        if (is_null($package)) {
            CdmlParser::error($node, "Types from '$packageAlias' cannot be imported. The package has not been loaded");
        }

        foreach ($package->getTypes() as $type) {
            if ($this->findInImportedTypes($type->getName())) {
                CdmlParser::error($node, "Imported type '{$type->getName()}' already exists");
            }

            $this->addToImportedTypes($type);
        }
    }

}

