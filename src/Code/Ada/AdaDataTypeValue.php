<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EDataTypeValue;
use ItiCps\Idmt\Model\EStructuralElement;

class AdaDataTypeValue extends EDataTypeValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        /** @var EDataType $elementType */
        $elementType = $element->getType()->getClassifier();
        $typeName = AdaHelper::getRecordName($elementType);

        $varname = $typeName . "_Tmp";

        // Declare block for local variable
        $declBlock = $code->addDeclareBlock();
        $declBlock->at("decls")->addVarDecl($varname, $typeName);

        // Initialize fields (record — classic notation)
        foreach ($this->getAttributeInits() as $attributeInit) {
            $attrMethod = AdaHelper::getMethodName("set", $attributeInit->getAttribute());
            $value = $attributeInit->getExpression()->getValue();
            $declBlock->addSentence("{$attrMethod} ({$varname}, {$value})");
        }

        // Assign to target (target is tagged — dot notation)
        $methodName = AdaHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $declBlock->addSentence("{$target}.{$methodName} ({$varname})");
    }
}
