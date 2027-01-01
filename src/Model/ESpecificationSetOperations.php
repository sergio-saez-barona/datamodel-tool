<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

trait ESpecificationSetOperations
{
    // createSet (main -> ESpecification) -> ESpecificationSet is static
    public static function createSet(ESpecification $main): ESpecificationSet
    {
        $set = ESpecificationSet::create();
        $set->setMain($main);
        $set->addSpecification($main);

        return $set;
    }

    /**
     * Adds the specification and, recursively, the ones of the packages it has loaded (its imports)
     */
    private function addSpecification(ESpecification $specification): void
    {
        foreach ($this->getSpecifications() as $added) {
            if ($added === $specification) {
                return;
            }
        }
        $this->addToSpecifications($specification);
        foreach ($specification->getLoadedPackages() as $package) {
            $imported = $package->getEContainer();
            if ($imported instanceof ESpecification) {
                $this->addSpecification($imported);
            }
        }
    }

}

