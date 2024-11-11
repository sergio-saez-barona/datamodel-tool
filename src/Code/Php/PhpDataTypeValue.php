<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EDataTypeValue;

class PhpDataTypeValue extends EDataTypeValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
