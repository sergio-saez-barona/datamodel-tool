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
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\ELiteralValue;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\LiteralKind;

class CppLiteralValue extends ELiteralValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        return match ($this->getLiteralKind()) {
            LiteralKind::Enumerate => $this->getEnumValue(),
            LiteralKind::String => '"' . $this->getLiteralValue() . '"',
            LiteralKind::Boolean => $this->getLiteralValue(),
            default => $this->getLiteralValue(),
        };
    }

    private function getEnumValue(): string
    {
        /** @var EEnumType $enumType */
        $enumType = $this->getClassifier();
        $typeName = CppHelper::getEnumName($enumType);
        $literal = $enumType->findInLiterals($this->getLiteralValue());

        return "{$typeName}::" . CppHelper::getEnumIdentifier($literal);
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = CppHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = $this->getValue();
        if ($target === "this") {
            $code->addSentence("{$methodName}({$value})");
        } else {
            $code->addSentence("{$target}.{$methodName}({$value})");
        }
    }
}
