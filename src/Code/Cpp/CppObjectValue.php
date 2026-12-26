<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EObjectValue;
use Ssaezba\DataModel\Model\EStructuralElement;

class CppObjectValue extends EObjectValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        // Scoped block
        $code->addText("{");
        $code->addTab();

        /** @var EClassType $instanceType */
        $instanceType = $this->getType()->getClassifier();
        $className = CppHelper::getClassName($instanceType);
        $ptrType = CppHelper::getPtrType($className);

        $varname = lcfirst($instanceType->getName()) . "_tmp";

        $code->addSentence("auto {$varname} = {$className}::create()");

        // Attribute initializations
        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->getExpression()->generateCode($code, $varname, $attributeInit->getAttribute());
        }

        // Reference initializations
        foreach ($this->getReferenceInits() as $referenceInit) {
            $referenceInit->getExpression()->generateCode($code, $varname, $referenceInit->getReference());
        }

        $methodName = CppHelper::getMethodName(($multiple) ? "add" : "set", $element);
        if ($target === "this") {
            $code->addSentence("{$methodName}({$varname})");
        } else {
            $code->addSentence("{$target}->{$methodName}({$varname})");
        }

        $code->addUntab();
        $code->addText("}");
    }
}
