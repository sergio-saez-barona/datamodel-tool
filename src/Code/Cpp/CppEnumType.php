<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class CppEnumType extends EEnumType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $typeName = CppHelper::getEnumName($this);

        // Header file
        $fileCode = CodeView::at("include")->addHfile($typeName, "hpp");

        // Includes
        $includes = $fileCode->at("includes");
        $includes->addInclude("map", true);
        $includes->addInclude("string", true);

        // Package header
        $includes->addInclude(CppHelper::getPackageHeaderName($this->getPackage()) . ".hpp");

        // IDML description comment
        $decls = $fileCode->at("decls");
        $decls->addCommentBlock($this->generateText(false), true);

        // Namespace
        $nsCode = $decls->addNamespace(CppHelper::getNamespace($this->getPackage()));

        // Enum class
        $enumCode = $nsCode->addEnumClass($typeName);

        foreach ($this->getLiterals() as $literal) {
            $enumCode->addValue(CppHelper::getEnumIdentifier($literal));
        }

        // Conversion maps
        $nsCode->addEmptyLine();

        // String to enum
        $nsCode->addText("static std::map<std::string,{$typeName}> convert{$typeName}FromString = {");
        $literals = $this->getLiterals();
        $count = count($literals);
        $i = 0;
        foreach ($literals as $literal) {
            $ident = CppHelper::getEnumIdentifier($literal);
            $label = $literal->getLabel();
            $comma = (++$i < $count) ? "," : "";
            $nsCode->addText("    { \"{$label}\", {$typeName}::{$ident} }{$comma}");
        }
        $nsCode->addText("};");

        $nsCode->addEmptyLine();

        // Enum to string
        $nsCode->addText("static std::map<{$typeName},std::string> convert{$typeName}ToString = {");
        $i = 0;
        foreach ($literals as $literal) {
            $ident = CppHelper::getEnumIdentifier($literal);
            $label = $literal->getLabel();
            $comma = (++$i < $count) ? "," : "";
            $nsCode->addText("    { {$typeName}::{$ident}, \"{$label}\" }{$comma}");
        }
        $nsCode->addText("};");
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $typeName = CppHelper::getEnumName($this);

        if ($cardinality instanceof SingleCardinality) {
            return $typeName;
        }

        // Array or map
        return "std::vector<{$typeName}>";
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }

        $literals = $this->getLiterals();
        $firstLiteral = reset($literals);
        if ($firstLiteral) {
            $enumName = CppHelper::getEnumName($this);
            $literalIdent = CppHelper::getEnumIdentifier($firstLiteral);
            return "{$enumName}::{$literalIdent}";
        }

        return "0";
    }
}
