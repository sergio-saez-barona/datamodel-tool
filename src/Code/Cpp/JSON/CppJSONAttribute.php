<?php

namespace ItiCps\Idmt\Code\Cpp\JSON;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EAttribute;

class CppJSONAttribute extends EAttribute implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
