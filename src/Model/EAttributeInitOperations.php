<?php

/**
 * @file EAttributeInitOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EAttributeInit EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;


use Ssaezba\DataModel\Input\CdmlParser;
use Ssaezba\AppSupport\Support\Facades\Log;

trait EAttributeInitOperations
{

    /* Operations */

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        // Check if the attribute associated with the initialisation exists
        if ($container instanceof EClassType) {
            $attribute = $container->findAttribute($this->getName());
        } elseif ($container instanceof ERecordType) {
            $attribute = $container->findInAttributes($this->getName());
        } else {
            $attribute = null;
            Log::emergency( "Attribute '{$this->getName()}' has an invalid container type");
        }

        if (is_null($attribute)) {
            CdmlParser::error($this,
                "Attribute '{$this->getName()}' not found in '{$container->getFullName()}'.");
        }

        // Check no default values are specified in the same definition
        // getContainer is only defined in first level initialisations
        if (!is_null($this->getContainer()?->findInAttributes($this->getName())?->getInitValue())) {
            CdmlParser::error($this, "Attribute '{$this->getName()}' already has a default value");
        }

        // Check attribute and initialisation cardinality
        $cardinality = $attribute->getCardinality();

        if ($cardinality->getKind() == CardinalityKind::Single &&
            $this->getExpression()->getKind() == AttributeExpressionKind::List) {
            CdmlParser::error($this, "Unexpected list initialization expression for attribute '{$attribute->getName()}.\n".
                "   A single value expression is expected");
        }

        if ($cardinality->getKind() != CardinalityKind::Single &&
            $this->getExpression()->getKind() != AttributeExpressionKind::List) {
            CdmlParser::error($this, "Unexpected single value initialization expression for attribute '{$attribute->getName()}.\n".
                "   A list expression is expected");
        }

        // Check right side of the initialisation using the type of the attribute
        $this->getExpression()->semanticCheck($attribute->getType()->getClassifier());

        $this->setAttribute($attribute);
    }
}

