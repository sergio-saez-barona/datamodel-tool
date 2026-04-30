<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\ERecordType;
use ItiCps\Idmt\Model\ERecordValue;
use ItiCps\Idmt\Model\EStructuralElement;

class PhpRecordValue extends ERecordValue implements CodeExpressionInterface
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

        /** @var ERecordType $elementType */
        $elementType = $element->getType()->getClassifier();

        $varname = "_" . lcfirst($elementType->getName());
        $varname = ($target != "this") ? "{$target}{$varname}" : $varname;

        $code->addSentence("\${$varname} = " . PhpHelper::getRecordTypeName($elementType) . "::create()");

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
