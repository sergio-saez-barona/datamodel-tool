<?php

namespace ItiCps\Idmt\Code\LANG;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\SRC_CLASS;

class DST_Entity extends SRC_CLASS implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
