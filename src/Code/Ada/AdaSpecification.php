<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\ESpecification;
use ItiCps\Code\Facades\Buffer;

class AdaSpecification extends ESpecification implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Buffer::setTabSize(3);
        $this->getPackage()->generateCode();
    }
}
