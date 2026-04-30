<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EAttributeInit;

class CppAttributeInit extends EAttributeInit implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $initCode = CodeView::at("init-code");

        $this->getExpression()->generateCode($initCode, "this", $this->getAttribute());
    }
}
