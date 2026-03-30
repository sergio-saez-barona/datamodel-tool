<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EReferenceInit;

class AdaReferenceInit extends EReferenceInit implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
