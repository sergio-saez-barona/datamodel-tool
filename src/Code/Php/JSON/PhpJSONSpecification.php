<?php

namespace ItiCps\Idmt\Code\Php\JSON;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\ESpecification;

class PhpJSONSpecification extends ESpecification implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $this->getPackage()->generateCode();
    }
}
