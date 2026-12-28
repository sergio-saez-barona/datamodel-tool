<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\PhpFastCode\Php\PhpTrait;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;

class PhpRecordType extends ERecordType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $this->generateTypeCode();

        $this->generateConstructor();

        $this->generateInitializationCode();

        if ($this->hasUserCode()) {
            $this->generateUserCode();
        }

        foreach ($this->getAttributes() as $attribute) {
            $attribute->generateCode();
        }

        foreach ($this->getOperations() as $operation) {
            $operation->generateCode();
        }

    }

    private function generateTypeCode(): void
    {
        $typeName = PhpHelper::getRecordTypeName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        $fileCode = CodeView::at("root")->addFile($typeName, $namespace);
        CodeView::link($fileCode, "file");

        // CDML description comment
        $fileCode->addCommentBlock($this->generateText(false), true);

        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($typeName);
        CodeView::link($classCode, "class");

        $classCode->setFinal(true); // RecordTypes cannot be extended

        // Include the operations trait if needed
        if ($this->hasUserCode()) {
            $classCode->addUse(PhpHelper::getTraitName($this));
        }
    }

    private function generateConstructor(): void
    {
        $methods = CodeView::at("class.methods");

        // Class constructor
        /** @var PhpMethod $methodCode */
        $methodCode = $methods->addMethod("__construct");
        $methodCode->setVisibility("public");

        // Initialization code
        /** @var TextBlock $initCode */
        $initCode = $methodCode->addTextBlock();
        $initCode->setConditionalHeader(true);
        $initHeader = $initCode->getHeader();
        $initHeader->addEmptyLine();
        $initHeader->addCommentLine("Initialization code");

        CodeView::link($initCode, "init-code");

        // Factory method
        $className = PhpHelper::getRecordTypeName($this);
        /** @var PhpMethod $methodCode */
        $methodCode = $methods->addMethod("create");
        $methodCode->setReturn($className)->setVisibility("public")->setPrefix("static");

        $methodCode->addSentence("return new {$className}()");
    }

    private function generateInitializationCode(): void
    {
        // Attribute initialization
        if (!empty($this->getAttributeInits())) {
            /** @var PhpAttributeInit $attributeInit */
            foreach ($this->getAttributeInits() as $attributeInit) {
                $attributeInit->generateCode();
            }
        }
    }

    private function generateUserCode(): void
    {
        $traitName = PhpHelper::getTraitName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        // Template of hand-written code: the header has no signature of generated code
        $fileCode = CodeView::at("root")->addFile($traitName, $namespace, "", true, false);
        CodeView::link($fileCode, "template");

        /** @var PhpTrait $traitCode */
        $traitCode = $fileCode->addTrait($traitName);
        CodeView::link($traitCode, "trait");
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        // Basic usage. Data Types are represented as objects
        $typeStr = PhpHelper::getRecordTypeName($this);

        // Cardinality modifications
        if ($cardinality instanceof SingleCardinality) {
            // The member is always nullable: a record has no default value, so it starts as null (issue #11)
            $typeStr = (!$cardinality->isRequired() || $use == TypeUsage::Member) ? "?{$typeStr}" : $typeStr;

            // In PHP objects does not require reference modifier when used as parameters
        } else { // array or map
            $typeStr = "array";

            // Array used as Parameter
            if ($use == TypeUsage::Parameter && $direction != ParameterDirection::In) {
                $typeStr .= "&";
            }
        }

        return $typeStr;
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "[]";
        } else {
            return "null";
        }
    }

}
