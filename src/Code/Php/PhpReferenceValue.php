<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EReferenceValue;

class PhpReferenceValue extends EReferenceValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }

    /**
     * It returns the string for an inline initialization of a reference
     */
    public function getValue(): string
    {
        return "";
    }

}
