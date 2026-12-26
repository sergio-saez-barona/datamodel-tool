<?php

/**
 * @file EModelElementOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     EModelElement EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EModelElementOperations
{

    /* Operations */

    /**
     * Operation findValue
     * @param string $detail
     * @param string $key
     * @return string|null
     */
    function findAnnotationValue(string $detail, string $key): ?string
    {
        return $this->findInAnnotations($detail)?->findInDetails($key)?->getValue();
    }

}
