<?php

namespace ItiCps\Idmt\Code\Cpp\Json;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EBasicType;

class CppJsonBasicType extends EBasicType implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
