<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EAttributeListValue;

class AdaAttributeListValue extends EAttributeListValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // TODO: Ada initialization code generation
    }
}
