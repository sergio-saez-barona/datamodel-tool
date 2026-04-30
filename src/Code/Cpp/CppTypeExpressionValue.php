<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Idmt\Model\ETypeExpressionValue;

class CppTypeExpressionValue extends ETypeExpressionValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = CppHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = '"' . $this->getValue() . '"';
        if ($target === "this") {
            $code->addSentence("{$methodName}({$value})");
        } else {
            $code->addSentence("{$target}.{$methodName}({$value})");
        }
    }
}
