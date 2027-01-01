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

