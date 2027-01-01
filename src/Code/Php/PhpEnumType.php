<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EEnumLiteral;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ELiteralValue;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\AppSupport\Utilities\Str;

class PhpEnumType extends EEnumType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Generate the file(s) and the class type inside
        $this->generateTypeCode();

        $this->generateEnumConstants();

        $this->generateEnumHelpers();

        $this->generateEnumOperations();
    }

    private function generateTypeCode(): void
    {
        $typeName = PhpHelper::getEnumName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        // Class file
        $fileCode = CodeView::at("root")->addFile($typeName, $namespace);
        CodeView::link($fileCode, "file");

        // CDML description comment
        $fileCode->addCommentBlock($this->generateText(false), true);

        // Class type
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($typeName);
        CodeView::link($classCode, "class");
    }

    private function generateEnumConstants(): void
    {
        $members = CodeView::at("class.members");

        $index = 0;
        foreach ($this->getLiterals() as $literal) {
            $ident = PhpHelper::getEnumIdentifier($literal);
            $members->addConst($ident, $index);
            $index++;
        }

        $members->addEmptyLine();
    }

    private function generateEnumHelpers(): void
    {
        $members = CodeView::at("class.members");

        $structDecl = $members->addStructDecl("convertStringToEnum", "private const");
        foreach ($this->getLiterals() as $literal) {
            $identifier = PhpHelper::getEnumIdentifier($literal);
            $literalStr = "\"{$literal->getLabel()}\" => self::$identifier";
            $structDecl->addValue($literalStr);
        }

        $members->addNewLine();

        $structDecl = $members->addStructDecl("convertEnumToString", "private const");
        foreach ($this->getLiterals() as $literal) {
            $identifier = PhpHelper::getEnumIdentifier($literal);
            $literalStr = "self::{$identifier} => \"{$literal->getLabel()}\"";
            $structDecl->addValue($literalStr);
        }

        $members->addNewLine();

        $structDecl = $members->addStructDecl("convertEnumToIdent", "private const");
        foreach ($this->getLiterals() as $literal) {
            $identifier = PhpHelper::getEnumIdentifier($literal);
            $literalStr = "self::$identifier => \"{$identifier}\"";
            $structDecl->addValue($literalStr);
        }

        $members->addNewLine();
    }

    private function generateEnumOperations(): void
    {
        $methods = CodeView::at("class.methods");

        // To Enum
        $methodCode = $methods->addMethod("toEnum");
        $methodCode->setReturn("?int")->setVisibility("public")->setPrefix("static");
        $methodCode->addParameter("label", "string");

        $methodCode->addSentence("return self::convertStringToEnum[\$label] ?? null");

        // To String
        $methodCode = $methods->addMethod("toString");
        $methodCode->setReturn("?string")->setVisibility("public")->setPrefix("static");
        $methodCode->addParameter("value", "int");

        $methodCode->addSentence("return self::convertEnumToString[\$value] ?? null");

        // To Enum
        $methodCode = $methods->addMethod("toIdent");
        $methodCode->setReturn("?string")->setVisibility("public")->setPrefix("static");
        $methodCode->addParameter("value", "int");

        $methodCode->addSentence("return self::convertEnumToIdent[\$value] ?? null");
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        // Basic usage. Enums are represented as integers
        $typeStr = "int";

        // Cardinality modifications
        if ($cardinality instanceof SingleCardinality) {
            $typeStr = (!$cardinality->isRequired()) ? "?{$typeStr}" : $typeStr;
        } else { // array or map
            $typeStr = "array";
        }

        // Use as Parameter
        if ($use == TypeUsage::Parameter && $direction != ParameterDirection::In) {
            $typeStr .= "&";
        }

        return $typeStr;
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "[]";
        }

        // Use the first literal constant as default value
        $literals = $this->getLiterals();
        $firstLiteral = reset($literals);
        if ($firstLiteral) {
            $enumName = PhpHelper::getEnumName($this);
            $literalIdent = PhpHelper::getEnumIdentifier($firstLiteral);
            return "{$enumName}::{$literalIdent}";
        }

        return "0";
    }

}
