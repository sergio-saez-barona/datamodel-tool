<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EAttributeListValue;

class CppAttributeListValue extends EAttributeListValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // TODO: C++ initialization code generation not yet implemented
    }
}
