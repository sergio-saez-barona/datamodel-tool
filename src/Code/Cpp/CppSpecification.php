<?php

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\ESpecification;

class CppSpecification extends ESpecification implements CodeEntityInterface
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
