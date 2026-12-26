<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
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

