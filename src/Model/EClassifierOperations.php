<?php

/**
 * @file EClassifierOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EClassifier EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EClassifierOperations
{
    /* Derived methods */

    /**
     * Returns attribute #fullName
     * @return string
     */
    public function getFullName(): string
    {
        return $this->getPackage()->getFullName() . "::" . $this->getName();
    }

    /**
     * Returns attribute #classifierEType
     * @return string
     */
    public function getClassifierEType(): string
    {
        return $this->getPackage()->getFullName() . "/" . $this->getName();
    }

    /* Operations */

    /**
     * Operation isSerializable
     * @return bool
     */
    function isSerializable(): bool
    {
        return !$this->isTransient();
    }

    /**
     * Operation getDefaultValue
     * @param ElementCardinality $cardinality
     * @return string
     */
    function getDefaultValue(ElementCardinality $cardinality): string
    {
        Log::backtrace();
        Log::emergency("Unimplemented method " . __METHOD__ . " has been called!");

        return "";
    }

    // getUsedTypes () -> ETypeReference {fullName}
    public function getUsedTypes(): array
    {
        // Default implementation
        return [];
    }

    // getUsedCardinalities () -> CardinalityKind []
    public function getUsedCardinalities(): array
    {
        // Default implementation
        return [];
    }
}

