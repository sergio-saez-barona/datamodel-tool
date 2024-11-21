<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EDataTypeValue;
use ItiCps\Idmt\Model\EStructuralElement;

class PhpDataTypeValue extends EDataTypeValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        // add a local scope
        $code->addText("{");
        $code->addTab();

        /** @var EDataType $elementType */
        $elementType = $element->getType()->getClassifier();

        $varname = "_" . lcfirst($elementType->getName());
        $varname = ($target != "this") ? "{$target}{$varname}" : $varname;

        $code->addSentence("\${$varname} = " . PhpHelper::getDataTypeName($elementType) . "::create()");

        /** @var PhpAttributeInit $attributeInit */
        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->getExpression()->generateCode($code, $varname, $attributeInit->getAttribute());
        }

        $code->addEmptyLine();
        $methodName = PhpHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $code->addSentence("\${$target}->{$methodName}(\${$varname})");

        $code->addUntab();
        $code->addText("}");
    }
}
