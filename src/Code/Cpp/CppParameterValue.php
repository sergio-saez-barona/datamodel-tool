<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Model\AttributeExpressionKind;
use Ssaezba\DataModel\Model\EParameterValue;
use Ssaezba\AppSupport\Support\Facades\Log;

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
