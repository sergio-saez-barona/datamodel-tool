<?php

/**
 * @file EClassValueOperations.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 *
 * @brief
 *     EClassValue EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Input\CdmlParser;

trait EClassValueOperations
{

    /* Operations */

    /**
     * Operation generateText
     * @return string
     */
    function generateText(): string
    {
        return $this->getType()->getName();
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        // Class inline initialization only are allowed in a class definition
        if (!($container instanceof EClassType)) {
            CdmlParser::error($this, "Container '{$container->getFullName()}' has an invalid type");
        }

        $classType = $this->getType()->getClassifier();
        if (!($classType instanceof EClassType)) {
            CdmlParser::error($this, "Type '{$this->getType()}' has an invalid type.\n" .
                "   A class type is expected");
        }

        /** @var EClassType $container */
        if (!$classType->instanceOf($container)) {
            CdmlParser::error($this, "Class '{$this->getType()}' does not extend '{$container->getFullName()}'");
        }

        if ($classType->isAbstract()) {
            CdmlParser::error($this, "An abstract class '{$classType->getFullName()}' cannot be used for initialization");
        }
    }
}

