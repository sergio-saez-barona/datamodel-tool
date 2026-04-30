<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Idmt\Model\ETypeExpressionValue;

class AdaTypeExpressionValue extends ETypeExpressionValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = AdaHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = '"' . $this->getValue() . '"';
        $code->addSentence("{$target}.{$methodName} ({$value})");
    }
}
