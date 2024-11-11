<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpTrait;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\ParameterDirection;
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
        $className = PhpHelper::getClassName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        $fileCode = CodeView::at("root")->addFile($className, $namespace);
        CodeView::link($fileCode, "file");

        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($className);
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

    public function getTypeString(int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $typeStr = $this->getName();

        return $typeStr;
    }

}
