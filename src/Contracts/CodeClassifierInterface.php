<?php

namespace ItiCps\Idmt\Contracts;

use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\TypeUsage;

interface CodeClassifierInterface extends CodeEntityInterface
{
    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string;
}