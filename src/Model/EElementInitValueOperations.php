<?php

/**
 * @file EElementInitValueOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EElementInitValue EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EElementInitValueOperations
{

    /* Operations */

    /**
     * Operation getValue
     * @return string
     */
    function getValue(): string
    {
        Log::backtrace();
        Log::emergency("Unimplemented method " . __METHOD__ . " has been called!");

        return "";
    }
}

