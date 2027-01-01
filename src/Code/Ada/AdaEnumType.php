<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;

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

        // CDML description comment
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
            ["Index_Type" => AdaHelper::getIndexTypeName(), "Element_Type" => $typeName]);
        $spec->addGenericInstance("package", $mapPkg, "Ada.Containers.Indefinite_Ordered_Maps",
            ["Key_Type" => "String", "Element_Type" => $typeName]);

        // Conversion function declarations
        $spec->addEmptyLine();
        $spec->addCommentLine("Conversion functions for {$typeName}");
        $spec->addFunction("To_{$typeName}")->setReturn($typeName)
            ->addParameter("Label", "String");
        $spec->addFunction("To_String")->setReturn("String")
            ->addParameter("Value", $typeName);
        $spec->addFunction("To_Ident")->setReturn("String")
            ->addParameter("Value", $typeName);

        $spec->addEmptyLine();

        // Body implementations
        $this->generateConversionBodies($typeName);
    }

    private function generateConversionBodies(string $typeName): void
    {
        $body = CodeView::at("root-body");
        $allLiterals = $this->getLiterals();

        // To_TypeName: string -> enum
        $body->addCommentLine("Converts a string label to {$typeName}");
        $func = $body->addFunction("To_{$typeName}", true);
        $func->setReturn($typeName);
        $func->addParameter("Label", "String");

        $first = true;
        foreach ($allLiterals as $literal) {
            $ident = AdaHelper::getEnumIdentifier($literal);
            $label = $literal->getLabel();
            if ($first) {
                $ifCode = $func->addIf("Label = \"{$label}\"");
                $ifCode->addSentence("return {$ident}");
                $first = false;
            } else {
                $elsifCode = $ifCode->at("elsif")->addElsif("Label = \"{$label}\"");
                $elsifCode->addSentence("return {$ident}");
            }
        }
        if (!$first) {
            $ifCode->at("else")->addSentence("raise Constraint_Error with \"Unknown {$typeName} label: \" & Label");
        }

        // To_String: enum -> string label
        $body->addCommentLine("Converts a {$typeName} value to its string label");
        $func = $body->addFunction("To_String", true);
        $func->setReturn("String");
        $func->addParameter("Value", $typeName);

        $caseCode = $func->addCaseStatement("Value");
        foreach ($allLiterals as $literal) {
            $ident = AdaHelper::getEnumIdentifier($literal);
            $label = $literal->getLabel();
            $caseCode->addCase($ident)->addSentence("return \"{$label}\"");
        }

        // To_Ident: enum -> identifier string
        $body->addCommentLine("Converts a {$typeName} value to its identifier");
        $func = $body->addFunction("To_Ident", true);
        $func->setReturn("String");
        $func->addParameter("Value", $typeName);

        $caseCode = $func->addCaseStatement("Value");
        foreach ($allLiterals as $literal) {
            $ident = AdaHelper::getEnumIdentifier($literal);
            $caseCode->addCase($ident)->addSentence("return \"{$ident}\"");
        }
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
