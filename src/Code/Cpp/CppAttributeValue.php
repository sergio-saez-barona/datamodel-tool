<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\AttributeExpressionKind;
use ItiCps\Idmt\Model\EAttributeValue;
use ItiCps\Support\Facades\Log;

class CppAttributeValue extends EAttributeValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        $kind = $this->getExpression()->getKind();
        if ($kind == AttributeExpressionKind::Literal || $kind == AttributeExpressionKind::Typeexp) {
            return $this->getExpression()->getValue();
        }

        Log::emergency("Attribute initialization of type '{$kind}' not supported for C++ inline values");
        return "";
    }

    public function generateCode(): void
    {
        // TODO: C++ initialization code generation not yet implemented
    }
}
