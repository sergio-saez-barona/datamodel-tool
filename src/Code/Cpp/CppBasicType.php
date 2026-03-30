<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EBasicType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Support\Facades\Log;

class CppBasicType extends EBasicType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Basic types map to native C++ types, no code generation needed
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $native = $this->findInRepresentations("c++");
        if (is_null($native)) {
            Log::warning("No C++ support for basic type '{$this->getName()}'");
            return "/* unknown */";
        }

        $typeStr = $native->getNativeType();

        if ($cardinality instanceof SingleCardinality) {
            // For parameters, pass by const reference for string types
            if ($use == TypeUsage::Parameter && $typeStr === "std::string") {
                return "const {$typeStr} &";
            }
            return $typeStr;
        }

        // Array or map
        return "std::vector<{$typeStr}>";
    }

    public function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }

        $native = $this->findInRepresentations("c++");
        if (is_null($native)) {
            return "";
        }

        return $native->getDefaultValue()?->getValue() ?? "";
    }
}
