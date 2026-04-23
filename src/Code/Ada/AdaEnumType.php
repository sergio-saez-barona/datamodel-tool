<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class AdaEnumType extends EEnumType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $typeName = AdaHelper::getEnumName($this);
        $spec = CodeView::at("root-spec-public");

        // IDML description comment
        $spec->addCommentLine($this->generateText(false));

        // Enum type: type Name is (Literal1, Literal2, ...);
        $literals = [];
        foreach ($this->getLiterals() as $literal) {
            $literals[] = AdaHelper::getEnumIdentifier($literal);
        }
        $definition = "(" . implode(", ", $literals) . ")";
        $spec->addTypeDecl($typeName, $definition);

        // Container instantiations
        $vecPkg = AdaHelper::getVectorPackageName($this->getName());
        $mapPkg = AdaHelper::getMapPackageName($this->getName());
        $spec->addGenericInstance("package", $vecPkg, "Ada.Containers.Vectors",
            ["Index_Type" => "Natural", "Element_Type" => $typeName]);
        $spec->addGenericInstance("package", $mapPkg, "Ada.Containers.Indefinite_Ordered_Maps",
            ["Key_Type" => "String", "Element_Type" => $typeName]);

        $spec->addEmptyLine();
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $typeName = AdaHelper::getEnumName($this);

        if ($cardinality instanceof SingleCardinality) {
            return $typeName;
        }

        if ($cardinality instanceof MapCardinality) {
            return AdaHelper::getMapPackageName($this->getName()) . ".Map";
        }

        return AdaHelper::getVectorPackageName($this->getName()) . ".Vector";
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }

        $literals = $this->getLiterals();
        $firstLiteral = reset($literals);
        if ($firstLiteral) {
            return AdaHelper::getEnumIdentifier($firstLiteral);
        }

        return "";
    }
}
