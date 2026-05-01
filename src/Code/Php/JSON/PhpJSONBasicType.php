<?php

namespace ItiCps\Idmt\Code\Php\JSON;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EBasicType;

class PhpJSONBasicType extends EBasicType implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
