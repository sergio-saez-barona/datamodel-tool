<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ELiteralValue;
use Ssaezba\DataModel\Model\LiteralKind;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpBasicType extends EBasicType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Basic types map to native PHP types, no code generation needed
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $native = $this->findInRepresentations("php");
        if (is_null($native)) {
            Log::warning("No PHP support for basic type '{$this->getName()}' (default 'mixed')");
            return "mixed";
        }

        // Basic usage. Basic types use PHP native types
        $typeStr = $native->getNativeType();

        // Cardinality modifications
        if (! $cardinality instanceof SingleCardinality) {
            // array or map
            $typeStr = "array";
        } elseif (!$cardinality->isRequired()) {
            $typeStr = "?$typeStr";
        }

        // Use as Parameter
        if ($use == TypeUsage::Parameter && $direction != ParameterDirection::In) {
            $typeStr .= "&";
        }

        return $typeStr;
    }

    public function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "[]";
        }

        $native = $this->findInRepresentations("php");
        if (is_null($native)) {
            Log::warning("No PHP support for basic type '{$this->getName()}' (default 'null')");
            return "null";
        }

        $default = $native->getDefaultValue();
        if (is_null($default)) {
            return "null";
        }
        // A string literal is only quoted for the PHP string type: '"0.0"' is the float 0.0 (issue #8)
        if ($default instanceof ELiteralValue && $default->getLiteralKind() == LiteralKind::String
            && $native->getNativeType() != "string") {
            return $default->getLiteralValue();
        }
        return $default->getValue();
    }


}
