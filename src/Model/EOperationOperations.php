<?php

/**
 * @file EOperationOperations.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 *
 * @brief
 *     EOperation EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EOperationOperations
{

    /* Operations */

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        // Log::info("Operation '{$this->getName()}' (" .
        //    ($this->getType()?->getLocalName() ?? "void") . ")");

    }

    function generateText(bool $includeParameters): string
    {
        $text = $this->getName();

        // Parameters
        $text .= " (";
        if ($includeParameters && !empty($this->getParameters())) {
            $params = [];
            foreach ($this->getParameters() as $parameter) {
                $params[] = $parameter->generateText();
            }
            $text .= implode(", ", $params);
        }
        $text .= ")";

        // Return type
        if ($this->getReturnKind() != DataKind::None) {
            $text .= ($this->getReturnKind() == DataKind::Reference) ? " -> " : " : ";
            $text .= $this->getType()->getName();

            // Return cardinality
            $cardinality = $this->getCardinality();
            switch ($cardinality->getKind()) {
                case CardinalityKind::Single:
                    /** @var SingleCardinality $cardinality */
                    if (!$cardinality->isRequired()) {
                        $text .= " ?";
                    }
                    break;
                case CardinalityKind::Array:
                    /** @var ArrayCardinality $cardinality */
                    $text .= " []";
                    break;
                case CardinalityKind::Map:
                    /** @var MapCardinality $cardinality */
                    $text .= " {" . $cardinality->getUsedIndex() . "}";
                    break;
            }
        }

        // Flags
        $flags = [];
        if ($this->getVisibility() != Visibility::Public) {
            $flags[] = Visibility::toString($this->getVisibility());
        }
        if ($this->isAbstract()) $flags[] = "abstract";
        if ($this->isFinal()) $flags[] = "final";
        if ($this->isStatic()) $flags[] = "static";

        if (!empty($flags)) {
            $text .= " is " . implode(" ", $flags);
        }

        return $text;
    }

}

