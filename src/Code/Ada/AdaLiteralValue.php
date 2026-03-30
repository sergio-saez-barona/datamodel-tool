<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\ELiteralValue;
use ItiCps\Idmt\Model\LiteralKind;

class AdaLiteralValue extends ELiteralValue implements CodeEntityInterface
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

    public function generateCode(): void
    {
        // TODO: Ada initialization code generation
    }
}
