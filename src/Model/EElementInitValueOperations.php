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

