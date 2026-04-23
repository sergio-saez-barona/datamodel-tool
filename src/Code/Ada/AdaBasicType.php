<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EBasicType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Support\Facades\Log;

class AdaBasicType extends EBasicType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Basic types map to native Ada types, no code generation needed
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $native = $this->findInRepresentations("ada");
        if (is_null($native)) {
            Log::warning("No Ada support for basic type '{$this->getName()}'");
            return "-- unknown type";
        }

        $typeStr = $native->getNativeType();

        if ($cardinality instanceof SingleCardinality) {
            // For parameters and returns, use String instead of Unbounded_String
            if ($typeStr === "Unbounded_String" && $use != TypeUsage::Member) {
                return "String";
            }
            return $typeStr;
        }

        if ($cardinality instanceof MapCardinality) {
            return AdaHelper::getMapPackageName($this->getName()) . ".Map";
        }

        return AdaHelper::getVectorPackageName($this->getName()) . ".Vector";
    }

    public function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }

        $native = $this->findInRepresentations("ada");
        if (is_null($native)) {
            return "";
        }

        return $native->getDefaultValue()?->getValue() ?? "";
    }
}
