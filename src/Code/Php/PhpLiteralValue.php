<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\ELiteralValue;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Idmt\Model\LiteralKind;

class PhpLiteralValue extends ELiteralValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        switch ($this->getLiteralKind()) {
            case LiteralKind::Enumerate:
                /** @var EEnumType $enumType */
                $enumType = $this->getClassifier();
                $typeName = PhpHelper::getEnumName($enumType);
                $value = "{$typeName}::" . PhpHelper::getEnumIdentifier($enumType->findInLiterals($this->getLiteralValue()));
                break;
            case LiteralKind::String:
                $value = "'{$this->getLiteralValue()}'";
                break;
            default:
                $value = $this->getLiteralValue();
        }

        return $value;
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = PhpHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = $this->getValue();
        $code->addSentence("\${$target}->{$methodName}($value)");
    }

}
