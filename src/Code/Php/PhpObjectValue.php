<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\ERecordType;
use ItiCps\Idmt\Model\EObjectValue;
use ItiCps\Idmt\Model\EStructuralElement;

class PhpObjectValue extends EObjectValue implements CodeExpressionInterface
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

        /** @var EClassType $instanceType */
        $instanceType = $this->getType()->getClassifier();

        $varname = "_" . lcfirst($instanceType->getName());
        $varname = ($target != "this") ? "{$target}{$varname}" : $varname;

        $code->addSentence("\${$varname} = " . PhpHelper::getClassName($instanceType) . "::create()");

        /** @var PhpAttributeInit $attributeInit */
        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->getExpression()->generateCode($code, $varname, $attributeInit->getAttribute());
        }

        /** @var PhpReferenceInit $referenceInit */
        foreach ($this->getReferenceInits() as $referenceInit) {
            $referenceInit->getExpression()->generateCode($code, $varname, $referenceInit->getReference());
        }

        $code->addEmptyLine();
        $methodName = PhpHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $code->addSentence("\${$target}->{$methodName}(\${$varname})");

        $code->addUntab();
        $code->addText("}");
    }
}
