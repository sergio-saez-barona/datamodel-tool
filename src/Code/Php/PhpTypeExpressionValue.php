<?php

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\ETypeExpressionValue;

class PhpTypeExpressionValue extends ETypeExpressionValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = PhpHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = $this->getValue();
        $code->addSentence("\${$target}->{$methodName}('$value');");
    }

}
