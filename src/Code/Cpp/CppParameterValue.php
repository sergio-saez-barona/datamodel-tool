<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Model\AttributeExpressionKind;
use ItiCps\Idmt\Model\EParameterValue;
use ItiCps\Support\Facades\Log;

class CppParameterValue extends EParameterValue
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
        if ($kind == AttributeExpressionKind::Literal) {
            $value = $this->getExpression()->getValue();
        } else {
            Log::backtrace();
            Log::emergency("Parameter initialization of type '" .
                AttributeExpressionKind::toString($kind) . "' not implemented yet!");
        }

        return $value;
    }

}
