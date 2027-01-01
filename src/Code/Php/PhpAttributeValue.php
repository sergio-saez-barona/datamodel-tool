<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\DataModel\Model\AttributeExpressionKind;
use Ssaezba\DataModel\Model\EAttributeValue;
use Ssaezba\AppSupport\Support\Facades\Log;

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
                AttributeExpressionKind::toString($kind) . "' not implemented yet!");
        }

        return $value;
    }

}
