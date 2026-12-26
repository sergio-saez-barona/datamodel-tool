<?php

/**
 * @file EReferenceListValueOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EReferenceListValue EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EReferenceListValueOperations
{

    /* Operations */

    /**
     * Operation generateText
     * @return string
     */
    function generateText(): string
    {
        $items = [];
        foreach ($this->getValues() as $value) {
            $items[] = $value->generateText();
        }
        return "[ " . implode(", ", $items) . " ]";
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        foreach ($this->getValues() as $value) {
            $value->semanticCheck($container);
        }
    }


}

