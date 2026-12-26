<?php

/**
 * @file EEnumTypeOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EEnumType EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EEnumTypeOperations
{

    /* Operations */

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        Log::info("Enum '{$this->getName()}'");

        /* To be implemented */
    }

    function generateText(bool $includeMembers): string
    {
        $text = "enum " . $this->getName();

        if ($includeMembers) {
            $text .= " {\n";
            $literals = [];
            foreach ($this->getLiterals() as $literal) {
                $entry = "    " . $literal->getName();
                if (!empty($literal->getLabel()) && $literal->getLabel() !== $literal->getName()) {
                    $entry .= ' as "' . $literal->getLabel() . '"';
                }
                if ($literal->getValue() != 0) {
                    $entry .= " = " . $literal->getValue();
                }
                $literals[] = $entry;
            }
            $text .= implode(",\n", $literals) . "\n}";
        }

        return $text;
    }

}

