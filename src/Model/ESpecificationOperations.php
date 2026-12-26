<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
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

