<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Model\AttributeExpressionKind;
use ItiCps\Idmt\Model\EParameterValue;
use ItiCps\Support\Facades\Log;

class AdaParameterValue extends EParameterValue
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        $kind = $this->getExpression()->getKind();
        if ($kind == AttributeExpressionKind::Literal) {
            return $this->getExpression()->getValue();
        }

        Log::emergency("Parameter initialization of type '{$kind}' not supported for Ada");
        return "";
    }
}
