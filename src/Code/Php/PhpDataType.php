<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class PhpDataType extends EDataType implements CodeClassifierInterface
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
        // Basic usage. Data Types are represented as objects
        $typeStr = PhpHelper::getDataTypeName($this);

        // Cardinality modifications
        if ($cardinality instanceof SingleCardinality) {
            $typeStr = (!$cardinality->isRequired()) ? "?{$typeStr}" : $typeStr;

            // In PHP objects does not require reference modifier when used as parameters
        } else { // array or map
            $typeStr = "array";

            // Array used as Parameter
            if ($use == TypeUsage::Parameter && $direction != ParameterDirection::In) {
                $typeStr .= " &";
            }
        }

        return $typeStr;
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "[]";
        } else {
            return "null";
        }
    }

}
