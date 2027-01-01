<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\DataModel\Model\EReferenceValue;

class PhpReferenceValue extends EReferenceValue
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * It returns the string for an inline initialization of a reference
     */
    public function getValue(): string
    {
        return "";
    }

}
