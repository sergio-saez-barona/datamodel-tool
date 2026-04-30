<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\ELiteralValue;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Idmt\Model\LiteralKind;

class AdaLiteralValue extends ELiteralValue implements CodeExpressionInterface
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
            LiteralKind::Boolean => ucfirst($this->getLiteralValue()),
            default => $this->getLiteralValue(),
        };
    }

    private function getEnumValue(): string
    {
        /** @var EEnumType $enumType */
        $enumType = $this->getClassifier();
        $literal = $enumType->findInLiterals($this->getLiteralValue());

        return AdaHelper::getEnumIdentifier($literal);
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = AdaHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = $this->getValue();
        $code->addSentence("{$target}.{$methodName} ({$value})");
    }
}
