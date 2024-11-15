<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpTrait;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class PhpClassType extends EClassType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $this->generateTypeCode();

        if ($this->hasUserCode()) {
            $this->generateUserCode();
        }

        foreach ($this->getAttributes() as $attribute) {
            $attribute->generateCode();
        }

        foreach ($this->getReferences() as $reference) {
            $reference->generateCode();
        }

        foreach ($this->getOperations() as $operation) {
            $operation->generateCode();
        }
    }

    private function generateTypeCode(): void
    {
        $typeName = PhpHelper::getClassName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        $fileCode = CodeView::at("root")->addFile($typeName, $namespace);
        CodeView::link($fileCode, "file");

        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($typeName);
        CodeView::link($classCode, "class");

        // Inheritance
        if ($this->getSuperType()) {
            $superClass = PhpHelper::getClassName($this->getParentClass());
            $superClass = ($this->getParentClass()->getPackage()->getFullName() == $this->getPackage()->getFullName())
                ? $superClass : "\\" . PhpHelper::getNamespace($this->getParentClass()->getPackage()) . "\\" . $superClass;
            $classCode->setSuperclass($superClass);
        }

        // Flags
        $classCode->setAbstract($this->isAbstract());
        $classCode->setFinal($this->isFinal());

        // Include the operations trait if needed
        if ($this->hasUserCode()) {
            $classCode->addUse(PhpHelper::getTraitName($this));
        }
    }

    private function generateUserCode(): void
    {
        $traitName = PhpHelper::getTraitName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        $fileCode = CodeView::at("root")->addFile($traitName, $namespace);
        CodeView::link($fileCode, "template");

        /** @var PhpTrait $traitCode */
        $traitCode = $fileCode->addTrait($traitName);
        CodeView::link($traitCode, "trait");
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        // Basic usage. Class Types are represented as objects, as expected
        $typeStr = PhpHelper::getClassName($this);

        // Cardinality modifications
        if ($cardinality instanceof SingleCardinality) {
            $typeStr = (!$cardinality->isRequired() or $use == TypeUsage::Member) ? "?{$typeStr}" : $typeStr;

            // In PHP objects does not require reference modifier when used as parameters
        } else { // array or map
            $typeStr = "array";

            // Array used as Parameter
            if ($use == TypeUsage::Parameter && $direction != ParameterDirection::In) {
                $typeStr .= " &";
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
