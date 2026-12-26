<?php

/**
 * @file EReferenceInitOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EReferenceInit EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Input\CdmlParser;
use Ssaezba\AppSupport\Support\Facades\Log;

trait EReferenceInitOperations
{

    /* Operations */

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        // Check if the reference associated with the initialization exists
        if ($container instanceof EClassType) {
            $reference = $container->findReference($this->getName());
        } else {
            $reference = null;
            Log::emergency( "Reference '{$this->getName()}' has an invalid container type");
        }

        if (is_null($reference)) {
            CdmlParser::error($this,
                "Reference '{$this->getName()}' not found in '{$container->getFullName()}'.");
        }

        // Check no default values are specified in the same definition
        // getContainer is only defined in first level initializations
        if (!is_null($this->getContainer()?->findInReferences($this->getName())?->getInitValue())) {
            CdmlParser::error($this, "Reference '{$this->getName()}' already has an inline initialization");
        }

        // Check reference and initialization cardinality
        $cardinality = $reference->getCardinality();

        if ($cardinality->getKind() == CardinalityKind::Single &&
            $this->getExpression()->getKind() == ReferenceExpressionKind::List) {
            CdmlParser::error($this, "Unexpected list initialization expression for reference '{$reference->getName()}'.\n".
                "   A single value expression is expected");
        }

        if ($cardinality->getKind() != CardinalityKind::Single &&
            $this->getExpression()->getKind() != ReferenceExpressionKind::List) {
            CdmlParser::error($this, "Unexpected single value initialization expression for reference '{$reference->getName()}.\n".
                "   A list expression is expected");
        }

        // Check reference bidirectional relationships
        if ($reference->getRelationKind() == ReferenceRelationship::Normal && !is_null($reference->getTarget())) {
            CdmlParser::error($this, "Reference '{$this->getName()}' is part of a bidirectional relationship.\n".
                "   Non-main side of the relationship cannot be initialized");
        }

        // Check right side of the initialization using the type of the reference
        $this->getExpression()->semanticCheck($reference->getType()->getClassifier());

        $this->setReference($reference);
    }


}

