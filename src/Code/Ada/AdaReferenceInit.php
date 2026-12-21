<?php

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EReferenceInit;

class AdaReferenceInit extends EReferenceInit implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $initCode = CodeView::at("init-code");

        $this->getExpression()->generateCode($initCode, "Self", $this->getReference());
    }
}
