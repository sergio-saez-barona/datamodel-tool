<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ERecordValue;
use Ssaezba\DataModel\Model\EStructuralElement;

class AdaRecordValue extends ERecordValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        /** @var ERecordType $elementType */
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
