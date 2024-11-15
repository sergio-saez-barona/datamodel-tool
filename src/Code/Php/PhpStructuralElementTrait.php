<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Code\Php\PhpMember;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\Permission;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

trait PhpStructuralElementTrait
{
    private function generateAccessMethods(Node $methods): void
    {
        if ($this->getPermissionKind() != Permission::WriteOnly) {
            $this->generateGetterCode($methods);

            if ($this->getCardinality()->getKind() == CardinalityKind::Map) {
                $this->generateFindCode($methods);
            }
        }

        if ($this->getPermissionKind() != Permission::ReadOnly) {
            if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
                $this->generateSetterCode($methods);
            } else {
                $this->generateAddCode($methods);
                $this->generateRemoveCode($methods);
            }
            $this->generateUnsetCode($methods);
        }
    }

    private function generateMember(Node $members): void
    {
        // Name
        $memberName = PhpHelper::getMemberName($this);

        // Type
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Member);

        // Default value
        $defaultValue = $this->getInitValue()?->getValue() ?? $this->getType()->getClassifier()->getDefaultValue($this->getCardinality());

        /** @var PhpMember $attribute */
        $isString = ($this->getCardinality() instanceof SingleCardinality && $this->getType()->getLocalName() == "ECore::EString");
        $member = $members->addMember($memberName, $memberType, $defaultValue, $isString);
        $member->setVisibility("private");
    }

    /**
     * @return string
     */
    private function getIndexMethodName(): string
    {
        $indexClassifier = $this->getType()->getClassifier();
        if ($indexClassifier instanceof EDataType) {
            $indexAttribute = $indexClassifier->findInAttributes($this->getCardinality()->getUsedIndex());
        } else {
            /** @var EClassType $indexClassifier */
            $indexAttribute = $indexClassifier->findAttribute($this->getCardinality()->getUsedIndex());
        }

        return PhpHelper::getMethodName("get", $indexAttribute);
    }


    /**
     * @param string $operation
     * @param Node $containerCode
     * @return PhpMethod
     */
    private function createAccessMethod(string $operation, Node $containerCode): PhpMethod
    {
        $methodName = PhpHelper::getMethodName($operation, $this);
        $methodCode = $containerCode->addMethod($methodName);
        $methodCode->setVisibility(PhpHelper::getVisibility($this));

        return $methodCode;
    }

    /**
     * @param ElementCardinality $returnCardinality
     * @param PhpMethod $methodCode
     * @return void
     */
    private function setReturnType(ElementCardinality $returnCardinality, PhpMethod $methodCode): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString($returnCardinality, TypeUsage::Return);
        $methodCode->setReturn($returnType);
    }

}