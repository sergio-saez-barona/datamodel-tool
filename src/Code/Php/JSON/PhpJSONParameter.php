<?php

namespace Ssaezba\DataModel\Code\Php\JSON;

use Ssaezba\PhpFastCode\Core\View;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\EParameter;

class PhpJSONParameter extends EParameter implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
