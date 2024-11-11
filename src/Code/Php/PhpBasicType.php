<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\EBasicType;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\TypeUsage;

class PhpBasicType extends EBasicType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }

    public function getTypeString(int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $native = $this->findInRepresentations("php");
        if (is_null($native)) {
            return $this->getName();
        }

        $typeStr = $native->getNativeType();

        return $typeStr;
    }

}
