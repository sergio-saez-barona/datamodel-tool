<?php

/**
 * @file EParameterOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EParameter EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EParameterOperations
{

    /* Operations */

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        /* To be implemented */
    }

    function generateText(): string
    {
        $text = $this->getName();

        // data kind: ':' for value, '->' for reference
        $text .= ($this->getDataKind() == DataKind::Reference) ? " -> " : " : ";

        // type
        $text .= $this->getType()->getName();

        // cardinality
        $text .= $this->generateCardinalityText();

        $defaultValue = $this->getDefaultValue();
        if (!empty($defaultValue)) {
            $text .= " = " . $defaultValue->generateText();
        }

        return $text;
    }

    private function generateCardinalityText(): string
    {
        $cardinality = $this->getCardinality();

        if ($cardinality instanceof SingleCardinality) {
            return $cardinality->isRequired() ? "" : " ?";
        } elseif ($cardinality instanceof ArrayCardinality) {
            if ($cardinality->getMin() == 0 && $cardinality->getMax() == 0) {
                return " []";
            }
            $range = "";
            if ($cardinality->getMin() > 0) $range .= $cardinality->getMin();
            $range .= "..";
            if ($cardinality->getMax() > 0) $range .= $cardinality->getMax();
            return " [{$range}]";
        } elseif ($cardinality instanceof MapCardinality) {
            $index = $cardinality->getUsedIndex();
            return empty($index) ? " {}" : " { {$index} }";
        }

        return "";
    }

}

