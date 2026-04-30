<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EAttributeListValue;
use ItiCps\Idmt\Model\EStructuralElement;

class AdaAttributeListValue extends EAttributeListValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        foreach ($this->getValues() as $expression) {
            $expression->generateCode($code, $target, $element, true);
        }
    }
}
