<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Model\AttributeExpressionKind;
use Ssaezba\DataModel\Model\EParameterValue;
use Ssaezba\AppSupport\Support\Facades\Log;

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
