<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\ETypeExpressionValue;

class AdaTypeExpressionValue extends ETypeExpressionValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
