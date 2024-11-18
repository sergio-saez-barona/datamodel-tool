<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EReferenceInit;

class PhpReferenceInit extends EReferenceInit implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $initCode = CodeView::at("init-code");

        $this->getExpression()->generateCode($initCode, "this", $this->getReference());
    }
}
