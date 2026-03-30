<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\ELiteralValue;
use ItiCps\Idmt\Model\LiteralKind;

class CppLiteralValue extends ELiteralValue implements CodeEntityInterface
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

    public function generateCode(): void
    {
        // TODO: C++ initialization code generation not yet implemented
    }
}
