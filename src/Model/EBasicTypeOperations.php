<?php

/**
 * @file EBasicTypeOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EBasicType EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EBasicTypeOperations
{

    /* Operations */

    // getUsedTypes () -> ETypeReference {fullName}
    public function getUsedTypes(): array
    {
        $usedTypes = [];

        // TODO: To be implemented

        return $usedTypes;
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        /* To be implemented */
    }

    function generateText(bool $includeMembers): string
    {
        $text = "type " . $this->getName();

        if ($includeMembers) {
            $text .= " {\n";
            foreach ($this->getRepresentations() as $repr) {
                $text .= '    in "' . $repr->getName() . '" as "' . $repr->getNativeType() . '"';
                if (!is_null($repr->getDefaultValue())) {
                    $text .= " = " . $repr->getDefaultValue()->generateText();
                }
                $text .= ";\n";
            }
            $text .= "}";
        }

        return $text;
    }

}

