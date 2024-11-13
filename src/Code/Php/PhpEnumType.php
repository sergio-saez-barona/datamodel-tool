<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class PhpEnumType extends EEnumType implements CodeClassifierInterface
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
        // Basic usage. Enums are represented as integers
        $typeStr = "int";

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

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() == CardinalityKind::Array) {
            return "[]";
        } else {
            return "0";
        }
    }

}
