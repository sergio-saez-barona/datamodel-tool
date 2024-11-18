<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Model\AttributeExpressionKind;
use ItiCps\Idmt\Model\EAttributeValue;
use ItiCps\Support\Facades\Log;

class PhpAttributeValue extends EAttributeValue
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * It returns the string for an inline initialization of an attribute
     */
    public function getValue(): string
    {
        $value = "null";

        $kind = $this->getExpression()->getKind();
        if ($kind == AttributeExpressionKind::Literal || $kind == AttributeExpressionKind::Typeexp) {
            $value = $this->getExpression()->getValue();
        } else {
            Log::backtrace();
            Log::emergency("Attribute initialization of type '" .
                AttributeExpressionKind::convertAttributeExpressionKindToString[$kind] . "' not implemented yet!");
        }

        return $value;
    }

}
