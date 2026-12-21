<?php

namespace Ssaezba\DataModel\Contracts;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Model\EStructuralElement;

interface CodeExpressionInterface
{
    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void;
}