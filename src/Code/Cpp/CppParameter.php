<?php

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\EParameter;

class CppParameter extends EParameter implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Parameters are generated inline by their containing operation
    }
}
