<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\DataModel\Model\LiteralKind;
use Ssaezba\DataModel\Model\NativeKind;
use Ssaezba\DataModel\Support\Std;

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
            // Parameters of native types declared "is reference" are passed by const reference
            if ($use == TypeUsage::Parameter && $native->getNativeKind() == NativeKind::Reference) {
                return "const {$typeStr} &";
            }
            return $typeStr;
        }
        if ($cardinality instanceof MapCardinality) {
            return "std::map<std::string,{$typeStr}>";
        }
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

        $literal = $native->getDefaultValue();
        if (is_null($literal)) {
            return "";
        }
        // A numeric type can have its default value quoted in the CDML ("0.0"): only strings are string literals
        if ($literal->getLiteralKind() == LiteralKind::String && $this->getFullName() != Std::EString) {
            return $literal->getLiteralValue();
        }
        return $literal->getValue();
    }
}
