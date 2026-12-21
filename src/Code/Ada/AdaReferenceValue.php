<?php

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\EReferenceValue;

class AdaReferenceValue extends EReferenceValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        // Reference inline values in Ada are typically initialized in the constructor
        return "";
    }

    public function generateCode(): void
    {
        // TODO: Ada initialization code generation
    }
}
