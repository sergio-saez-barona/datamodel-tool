<?php

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\ETypeExpressionValue;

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
