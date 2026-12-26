<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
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

