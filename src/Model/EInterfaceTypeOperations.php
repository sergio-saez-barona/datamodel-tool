<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EInterfaceTypeOperations
{

    /* Operations */

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        /* To be implemented */
    }

    function generateText(bool $includeMembers): string
    {
        $text = "interface " . $this->getName();

        if (!is_null($this->getSuperType())) {
            $text .= " extends " . $this->getSuperType()->getName();
        }

        $flags = [];
        if ($this->isVirtual()) $flags[] = "virtual";
        if (!empty($flags)) {
            $text .= " is " . implode(" ", $flags);
        }

        if ($includeMembers) {
            $text .= " {\n";
            foreach ($this->getOperations() as $operation) {
                $text .= "    " . $operation->generateText(true) . ";\n";
            }
            $text .= "}";
        }

        return $text;
    }

    // getUsedTypes () -> ETypeReference {fullName}
    public function getUsedTypes(): array
    {
        $usedTypes = [];

        // Super type
        if ($this->getSuperType()) {
            $usedTypes[$this->getSuperType()->getFullName()] = $this->getSuperType();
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
}

