<?php

namespace Ssaezba\DataModel\Code\Cpp\JSON;

use Ssaezba\PhpFastCode\Core\View;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\EPackage;

class CppJSONPackage extends EPackage implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
