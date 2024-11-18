<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Model\EReferenceValue;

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
