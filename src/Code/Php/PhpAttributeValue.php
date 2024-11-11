<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EAttributeValue;

class PhpAttributeValue extends EAttributeValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }

    /**
     * It returns the string for an inline initialization of an attribute
     */
    public function getValueString(): string
    {
        return "";
    }

}
