<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Code\Php\PhpMember;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Model\AttributeExpressionKind;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\EAttributeInit;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\Permission;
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

        if ($this instanceof EReference &&
            (($this->getInitValue()) ||
                ($this->getContainerClass()->findInReferenceInits($this->getName())))) {
            $defaultValue = null;
        } elseif ($this instanceof EAttribute &&
            /** @var EAttributeInit $initAttribute */
            ($initAttribute = $this->getContainer()->findInAttributeInits($this->getName())) &&
            ($initAttribute->getExpression()->getKind() == AttributeExpressionKind::Datatype)) {
            $defaultValue = null;
        }


        // IDML description comment
        $members->addCommentLine($this->generateText());

        /** @var PhpMember $attribute */
        $member = $members->addMember($memberName, $memberType, $defaultValue);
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

        // PHPDoc comment
        $memberName = PhpHelper::getMemberName($this);
        $isRef = ($this instanceof EReference);
        $kind = $isRef ? "reference" : "attribute";
        $cardinalityKind = $this->getCardinality()->getKind();
        $typeName = $this->getType()->getName();
        $collectionKind = ($cardinalityKind == CardinalityKind::Map) ? "map" : "list";

        $doc = match ($operation) {
            "get" => ($cardinalityKind == CardinalityKind::Single)
                ? "Returns {$kind} #{$memberName}"
                : "Returns the {$collectionKind} of {$kind}s in #{$memberName}",
            "set" => "Sets {$kind} #{$memberName}",
            "unset" => ($cardinalityKind == CardinalityKind::Single)
                ? "Unsets {$kind} #{$memberName}"
                : "Clears the {$collectionKind} of {$kind}s in #{$memberName}",
            "find" => "Finds a #{$typeName} in {$collectionKind} #{$memberName}, null otherwise",
            "add" => "Adds a #{$typeName} to the {$collectionKind} in #{$memberName}",
            "remove" => "Removes a #{$typeName} from the {$collectionKind} in #{$memberName}",
            default => "",
        };

        if (!empty($doc)) {
            $comment = $containerCode->addCommentBlock($doc, true);

            // Add @return Type[] for collection getters
            if ($operation == "get" && $cardinalityKind != CardinalityKind::Single) {
                $comment->addLine("@return {$typeName}[]");
            }
        }

        /** @var PhpMethod $methodCode */
        $methodCode = $containerCode->addMethod($methodName);
        $methodCode->setVisibility(PhpHelper::getVisibility($this));
        $methodCode->setPrefix("final");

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
        $cardinality = clone $returnCardinality;
        if ($this instanceof EReference and $this->isRefinement()) {
            $cardinality->setRequired(false);
        }
        $returnType = $classifier->getTypeString($cardinality, TypeUsage::Return);
        $methodCode->setReturn($returnType);
    }

}