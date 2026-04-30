<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\ERecordType;
use ItiCps\Idmt\Model\ERecordValue;
use ItiCps\Idmt\Model\EStructuralElement;

class CppRecordValue extends ERecordValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        /** @var ERecordType $elementType */
        $elementType = $element->getType()->getClassifier();
        $typeName = CppHelper::getRecordTypeName($elementType);

        $varname = lcfirst($elementType->getName()) . "_tmp";

        // Scoped block to avoid variable name conflicts
        $code->addText("{");
        $code->addTab();

        $code->addSentence("{$typeName} {$varname}");

        /** @var CppAttributeInit $attributeInit */
        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->getExpression()->generateCode($code, $varname, $attributeInit->getAttribute());
        }

        $methodName = CppHelper::getMethodName(($multiple) ? "add" : "set", $element);
        if ($target === "this") {
            $code->addSentence("{$methodName}({$varname})");
        } else {
            $code->addSentence("{$target}.{$methodName}({$varname})");
        }

        $code->addUntab();
        $code->addText("}");
    }
}
