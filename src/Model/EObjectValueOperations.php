<?php

/**
 * @file EObjectValueOperations.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 *
 * @brief
 *     EObjectValue EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Input\CdmlParser;

trait EObjectValueOperations
{

    /* Operations */

    /**
     * Operation generateText
     * @return string
     */
    function generateText(): string
    {
        $text = $this->getType()->getName() . " {";

        $inits = [];
        foreach ($this->getAttributeInits() as $init) {
            $inits[] = $init->getName() . " = " . $init->getExpression()->generateText();
        }
        foreach ($this->getReferenceInits() as $init) {
            $inits[] = $init->getName() . " <- " . $init->getExpression()->generateText();
        }

        if (!empty($inits)) {
            $text .= " " . implode(", ", $inits) . " ";
        }

        $text .= "}";
        return $text;
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        if (!($container instanceof EClassType)) {
            CdmlParser::error($this, "Container '{$container->getFullName()}' has an invalid type,\n" .
                "   A class type is expected");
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

        // Check the attribute initializations using the actual class type
        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->semanticCheck($classType);
        }

        // Check the reference initializations using the actual class type
        foreach ($this->getReferenceInits() as $referenceInit) {
            $referenceInit->semanticCheck($classType);
        }
    }


}

