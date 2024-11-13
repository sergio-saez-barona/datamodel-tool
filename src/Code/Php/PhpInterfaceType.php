<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\EInterfaceType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\TypeUsage;

class PhpInterfaceType extends EInterfaceType implements CodeClassifierInterface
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
        $typeStr = $this->getName();

        return $typeStr;
    }

    function getDefaultValue(): string
    {
        return "null";
    }

}
