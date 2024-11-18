<?php

namespace ItiCps\Idmt\Contracts;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Model\EStructuralElement;

interface CodeExpressionInterface
{
    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void;
}