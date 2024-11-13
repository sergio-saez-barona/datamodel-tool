<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\ArrayCardinality;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EBasicType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Support\Facades\Log;

class PhpBasicType extends EBasicType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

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
        if ($cardinality instanceof SingleCardinality) {
            $typeStr = (!$cardinality->isRequired()) ? "?{$typeStr}" : $typeStr;
        } else { // array or map
            $typeStr = "array";
        }

        // Use as Parameter
        if ($use == TypeUsage::Parameter && $direction != ParameterDirection::In) {
            $typeStr .= " &";
        }

        return $typeStr;
    }

    public function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() == CardinalityKind::Array) {
            return "[]";
        }

        $native = $this->findInRepresentations("php");
        if (is_null($native)) {
            Log::warning("No PHP support for basic type '{$this->getName()}' (default 'null')");
            return "null";
        }

        $defaultValue = $native->getDefaultValue()?->getValue() ?? "null";

        if ($native->getNativeType() == "string") {
            $defaultValue = "'{$defaultValue}'";
        }

        return $defaultValue;
    }


}
