<?php

namespace Ssaezba\DataModel\Code\Ada\JSON;

use Ssaezba\PhpFastCode\Core\View;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\ESpecification;

class AdaJSONSpecification extends ESpecification implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
