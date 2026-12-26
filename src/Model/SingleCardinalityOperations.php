<?php

/**
 * @file SingleCardinalityOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     SingleCardinality EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait SingleCardinalityOperations
{

    /* Operations */

    /**
     * Operation createOptional
     * @return SingleCardinality
     */
    static function createOptional(): SingleCardinality
    {
        $singleCardinality = SingleCardinality::create();
        $singleCardinality->setRequired(false);

        return $singleCardinality;
    }


}

