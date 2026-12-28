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
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\LiteralKind;
use Ssaezba\DataModel\Support\Std;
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
        // The containers of the basic types are instantiated in the root package of the core types
        if ($this->getPackage()->getName() != AdaHelper::getCorePackageName()) {
            return;
        }
        $native = $this->findInRepresentations("ada");
        if (is_null($native)) {
            return;
        }
        $typeStr = $native->getNativeType();
        $withs = CodeView::at("root-spec-file.withs");
        foreach ($native->getRequiredUrls() as $url) {
            $withs->addWith($url, true);
        }
        $spec = CodeView::at("root-spec-public");
        $spec->addGenericInstance("package", AdaHelper::getVectorPackageName($this->getName()), "Ada.Containers.Vectors",
            ["Index_Type" => AdaHelper::getIndexTypeName(), "Element_Type" => $typeStr]);
        $spec->addGenericInstance("package", AdaHelper::getMapPackageName($this->getName()), "Ada.Containers.Indefinite_Ordered_Maps",
            ["Key_Type" => "String", "Element_Type" => $typeStr]);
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
            return AdaHelper::getCorePackageName() . "." . AdaHelper::getMapPackageName($this->getName()) . ".Map";
        }
        return AdaHelper::getCorePackageName() . "." . AdaHelper::getVectorPackageName($this->getName()) . ".Vector";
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
