<?php

namespace Ssaezba\DataModel\Contracts;

use Ssaezba\PhpFastCode\Core\View;

interface CodeEntityInterface
{
    public function generateCode(): void;

}