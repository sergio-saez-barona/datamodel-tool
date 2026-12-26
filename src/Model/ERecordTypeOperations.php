<?php

/**
 * @file ERecordTypeOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     ERecordType EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait ERecordTypeOperations
{

    /* Operations */

    // getUsedTypes () -> ETypeReference {fullName}
    public function getUsedTypes(): array
    {
        $usedTypes = [];

        // Attribute types
        foreach ($this->getAttributes() as $attribute) {
            $usedTypes[$attribute->getType()->getFullName()] = $attribute->getType();
        }

        // Operation return types and parameter types
        foreach ($this->getOperations() as $operation) {
            if ($operation->getType()) {
                $usedTypes[$operation->getType()->getFullName()] = $operation->getType();
            }
            foreach ($operation->getParameters() as $parameter) {
                $usedTypes[$parameter->getType()->getFullName()] = $parameter->getType();
            }
        }

        return $usedTypes;
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        foreach ($this->getAttributes() as $attribute) {
            $attribute->semanticCheck();
        }

        foreach ($this->getOperations() as $operation) {
            $operation->semanticCheck();
        }

        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->semanticCheck($this);
        }
    }

    function generateText(bool $includeMembers): string
    {
        $text = "record " . $this->getName();

        if ($includeMembers) {
            $text .= " {\n";
            foreach ($this->getAttributes() as $attribute) {
                $text .= "    " . $attribute->generateText() . ";\n";
            }
            foreach ($this->getOperations() as $operation) {
                $text .= "    " . $operation->generateText(true) . ";\n";
            }
            foreach ($this->getAttributeInits() as $init) {
                $text .= "    " . $init->getName() . " = " . $init->getExpression()->generateText() . ";\n";
            }
            $text .= "}";
        }

        return $text;
    }

}

