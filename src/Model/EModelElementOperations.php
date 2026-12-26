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
