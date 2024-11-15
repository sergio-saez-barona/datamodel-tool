<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\AttributeExpressionKind;
use ItiCps\Idmt\Model\EAttributeValue;
use ItiCps\Support\Facades\Log;

class PhpAttributeValue extends EAttributeValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }

    /**
     * It returns the string for an inline initialization of an attribute
     */
    public function getValue(): string
    {
        $value = "null";

        $kind = $this->getExpression()->getKind();
        if ($kind == AttributeExpressionKind::Literal) {
            $value = $this->getExpression()->getValue();
            if ($this->getAttribute()->getType()->getClassifier()->getFullName() == "ECore::EString") {
                $value = "'" . trim($value, "\"'") . "'";
            }
        } else {
            Log::backtrace();
            Log::emergency("Attribute initialization of type '" .
                AttributeExpressionKind::convertAttributeExpressionKindToString[$kind] . "' not implemented yet!");
        }

        return $value;
    }

}
