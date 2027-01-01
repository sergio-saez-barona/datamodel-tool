<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\AttributeExpressionKind;
use Ssaezba\DataModel\Model\EAttributeValue;
use Ssaezba\AppSupport\Support\Facades\Log;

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
