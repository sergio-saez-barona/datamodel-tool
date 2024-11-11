<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EObjectValue;

class PhpObjectValue extends EObjectValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
