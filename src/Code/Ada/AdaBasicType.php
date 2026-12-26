<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\AppSupport\Support\Facades\Log;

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
