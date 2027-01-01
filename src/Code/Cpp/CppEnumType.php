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
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;

class CppEnumType extends EEnumType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $this->generateEnumHeader();
        $this->generateHelperSource();
    }

    private function generateEnumHeader(): void
    {
        $typeName = CppHelper::getEnumName($this);
        $helperName = "{$typeName}Enum";

        // Header file
        $fileCode = CodeView::at("include")->addHfile($typeName, "hpp");

        $includes = $fileCode->at("includes");
        $includes->addInclude("map", true);
        $includes->addInclude("string", true);
        $includes->addInclude(CppHelper::getPackageHeaderName($this->getPackage()) . ".hpp");

        $decls = $fileCode->at("decls");
        $decls->addCommentBlock($this->generateText(false), true);

        $nsCode = $decls->addNamespace(CppHelper::getNamespace($this->getPackage()));

        // Enum class
        $enumCode = $nsCode->addEnumClass($typeName);
        foreach ($this->getLiterals() as $literal) {
            $enumCode->addValue(CppHelper::getEnumIdentifier($literal));
        }

        $nsCode->addEmptyLine();

        // Helper class with conversion methods
        $nsCode->addCommentBlock("Helper class for {$typeName} conversions", true);
        $classCode = $nsCode->addClass($helperName);

        // Public static methods
        $publicMethods = $classCode->at("methods.public");

        // toEnum: string -> enum
        $publicMethods->addCommentBlock("Converts a string label to {$typeName}", true);
        $publicMethods->addMethod("toEnum")->setReturn("static {$typeName}")
            ->addParameter("label", "const std::string &");

        // toString: enum -> string
        $publicMethods->addCommentBlock("Converts a {$typeName} value to its string label", true);
        $publicMethods->addMethod("toString")->setReturn("static std::string")
            ->addParameter("value", $typeName);

        // toIdent: enum -> identifier string
        $publicMethods->addCommentBlock("Converts a {$typeName} value to its identifier", true);
        $publicMethods->addMethod("toIdent")->setReturn("static std::string")
            ->addParameter("value", $typeName);
    }

    private function generateHelperSource(): void
    {
        $typeName = CppHelper::getEnumName($this);
        $helperName = "{$typeName}Enum";
        $literals = $this->getLiterals();

        // Source file
        $srcFile = CodeView::at("src")->addCfile($typeName, "cpp");

        $srcIncludes = $srcFile->at("includes");
        $srcIncludes->addInclude("{$typeName}.hpp");
        $srcIncludes->addInclude("stdexcept", true);

        $defs = $srcFile->at("defs");
        $defs->addText("using namespace " . CppHelper::getNamespace($this->getPackage()) . ";");
        $defs->addEmptyLine();

        // Conversion maps (internal)
        $defs->addText("static const std::map<std::string,{$typeName}> stringToEnum = {");
        $count = count($literals);
        $i = 0;
        foreach ($literals as $literal) {
            $ident = CppHelper::getEnumIdentifier($literal);
            $label = $literal->getLabel();
            $comma = (++$i < $count) ? "," : "";
            $defs->addText("    { \"{$label}\", {$typeName}::{$ident} }{$comma}");
        }
        $defs->addText("};");
        $defs->addEmptyLine();

        $defs->addText("static const std::map<{$typeName},std::string> enumToString = {");
        $i = 0;
        foreach ($literals as $literal) {
            $ident = CppHelper::getEnumIdentifier($literal);
            $label = $literal->getLabel();
            $comma = (++$i < $count) ? "," : "";
            $defs->addText("    { {$typeName}::{$ident}, \"{$label}\" }{$comma}");
        }
        $defs->addText("};");
        $defs->addEmptyLine();

        $defs->addText("static const std::map<{$typeName},std::string> enumToIdent = {");
        $i = 0;
        foreach ($literals as $literal) {
            $ident = CppHelper::getEnumIdentifier($literal);
            $comma = (++$i < $count) ? "," : "";
            $defs->addText("    { {$typeName}::{$ident}, \"{$ident}\" }{$comma}");
        }
        $defs->addText("};");
        $defs->addEmptyLine();

        // toEnum implementation
        $defs->addCommentBlock("Converts a string label to {$typeName}", true);
        $method = $defs->addMethod("{$helperName}::toEnum", true);
        $method->setReturn($typeName);
        $method->addParameter("label", "const std::string &");
        $method->addSentence("auto it = stringToEnum.find(label)");
        $method->addSentence("if (it != stringToEnum.end()) return it->second");
        $method->addSentence("throw std::invalid_argument(\"Unknown {$typeName} label: \" + label)");

        // toString implementation
        $defs->addCommentBlock("Converts a {$typeName} value to its string label", true);
        $method = $defs->addMethod("{$helperName}::toString", true);
        $method->setReturn("std::string");
        $method->addParameter("value", $typeName);
        $method->addSentence("auto it = enumToString.find(value)");
        $method->addSentence("if (it != enumToString.end()) return it->second");
        $method->addSentence("return \"\"");

        // toIdent implementation
        $defs->addCommentBlock("Converts a {$typeName} value to its identifier", true);
        $method = $defs->addMethod("{$helperName}::toIdent", true);
        $method->setReturn("std::string");
        $method->addParameter("value", $typeName);
        $method->addSentence("auto it = enumToIdent.find(value)");
        $method->addSentence("if (it != enumToIdent.end()) return it->second");
        $method->addSentence("return \"\"");
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $typeName = CppHelper::getEnumName($this);

        if ($cardinality instanceof SingleCardinality) {
            return $typeName;
        }

        if ($cardinality instanceof MapCardinality) {
            return "std::map<std::string,{$typeName}>";
        }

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
