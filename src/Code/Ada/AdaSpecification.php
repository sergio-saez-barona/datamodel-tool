<?php

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\ESpecification;
use Ssaezba\PhpFastCode\Facades\Buffer;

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
