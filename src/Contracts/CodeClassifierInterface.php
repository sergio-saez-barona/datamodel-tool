<?php

namespace Ssaezba\DataModel\Contracts;

use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\TypeUsage;

interface CodeClassifierInterface extends CodeEntityInterface
{
    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string;
}