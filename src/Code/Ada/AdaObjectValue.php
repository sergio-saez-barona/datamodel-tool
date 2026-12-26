<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EObjectValue;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\AppSupport\Utilities\Str;

class AdaObjectValue extends EObjectValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        /** @var EClassType $instanceType */
        $instanceType = $this->getType()->getClassifier();
        $createName = "Create_" . Str::pascal($instanceType->getName());

        $varname = Str::pascal($instanceType->getName()) . "_Tmp";

        // Declare block for local variable
        $declBlock = $code->addDeclareBlock();
        $declBlock->at("decls")->addVarDecl($varname, AdaHelper::getAccessName($instanceType), $createName);

        // Attribute initializations (tagged type via access — use dot notation via delegation)
        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->getExpression()->generateCode($declBlock, $varname, $attributeInit->getAttribute());
        }

        // Reference initializations (tagged type via access — use dot notation via delegation)
        foreach ($this->getReferenceInits() as $referenceInit) {
            $referenceInit->getExpression()->generateCode($declBlock, $varname, $referenceInit->getReference());
        }

        // Add or set to target (target is tagged)
        $methodName = AdaHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $declBlock->addSentence("{$target}.{$methodName} ({$varname})");
    }
}
