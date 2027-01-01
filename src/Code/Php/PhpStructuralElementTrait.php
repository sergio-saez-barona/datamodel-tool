<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Php\PhpMember;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\AttributeExpressionKind;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\ClassifierKind;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EAttributeInit;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\Permission;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Model\Visibility;

trait PhpStructuralElementTrait
{
    private function generateAccessMethods(): void
    {
        if ($this->getPermissionKind() != Permission::WriteOnly) {
            $this->generateGetterCode();

            if ($this->getCardinality()->getKind() == CardinalityKind::Map) {
                $this->generateFindCode();
            }
        }

        if ($this->getPermissionKind() != Permission::ReadOnly) {
            if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
                $this->generateSetterCode();
            } else {
                $this->generateAddCode();
                $this->generateRemoveCode();

                // deleteFrom: removes by element using usedIndex (maps only)
                if ($this->getCardinality() instanceof MapCardinality &&
                    !empty($this->getCardinality()->getUsedIndex())) {
                    $this->generateDeleteCode();
                }
            }
            $this->generateUnsetCode();
        }
    }

    private function generateMember(): void
    {
        $members = CodeView::at("class.members");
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
            ($initAttribute->getExpression()->getKind() == AttributeExpressionKind::Record)) {
            $defaultValue = null;
        }


        // CDML description comment
        $members->addCommentLine($this->generateText());

        /** @var PhpMember $attribute */
        $member = $members->addMember($memberName, $memberType, $defaultValue);
        $member->setVisibility("private");
    }

    /**
     * Attribute used as index of the map
     */
    private function getIndexAttribute(): EAttribute
    {
        $indexClassifier = $this->getType()->getClassifier();
        if ($indexClassifier instanceof ERecordType) {
            return $indexClassifier->findInAttributes($this->getCardinality()->getUsedIndex());
        }
        /** @var EClassType $indexClassifier */
        return $indexClassifier->findAttribute($this->getCardinality()->getUsedIndex());
    }

    /**
     * Expression of the map key of an element: the value of its index attribute, converted to
     * its identifier if the index is an enumeration (map keys are strings)
     */
    private function getIndexKeyExpression(string $element): string
    {
        $indexAttribute = $this->getIndexAttribute();
        $value = sprintf("%s->%s()", $element, PhpHelper::getMethodName("get", $indexAttribute));
        $indexClassifier = $indexAttribute->getType()->getClassifier();
        if ($indexClassifier->getKind() == \Ssaezba\DataModel\Model\ClassifierKind::EnumType) {
            return "\\" . PhpHelper::getNamespace($indexClassifier->getPackage()) . "\\" . $indexClassifier->getName() . "::toIdent({$value})";
        }

        return $value;
    }


    /**
     * @param string $operation
     * @param string|null $methodName name of the method, if it is not the one of the operation (deferred references)
     * @param string $description comment of the method, if it is not the one of the operation
     * @return PhpMethod
     */
    private function createAccessMethod(string $operation, ?string $methodName = null, string $description = ''): PhpMethod
    {
        $methodName ??= PhpHelper::getMethodName($operation, $this);

        // Derived members go to the trait, normal/alias/refined go to the class
        $isRef = ($this instanceof EReference);
        $isDerived = $isRef ? ($this->isDerived() && !$this->isRefinement()) : ($this->isDerived() && !$this->isAlias());
        $containerCode = $isDerived ? CodeView::at("trait.methods") : CodeView::at("class.methods");

        // PHPDoc comment
        $memberName = PhpHelper::getMemberName($this);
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
            "delete" => "Deletes a #{$typeName} from the {$collectionKind} in #{$memberName}",
            default => "",
        };
        if ($description !== '') {
            $doc = $description;
        }

        if (!empty($doc)) {
            $comment = $containerCode->addCommentBlock($doc, true);

            // Add @return Type[] for collection getters
            if ($operation == "get" && $cardinalityKind != CardinalityKind::Single) {
                if ($this->getType()->getClassifier()->getKind() == ClassifierKind::BasicType) {
                    /** @var PhpBasicType $basicType */
                    $basicType = $this->getType()->getClassifier();
                    $typeName = $basicType->getTypeString(SingleCardinality::create(), TypeUsage::Return);
                }
                $comment->addLine("@return {$typeName}[]");
            }
        }

        /** @var PhpMethod $methodCode */
        $methodCode = $containerCode->addMethod($methodName);
        $methodCode->setVisibility(PhpHelper::getVisibility($this));
        if ($this->getVisibility() != Visibility::Private && PhpHelper::isFinalAccessors()) {
            // A private method cannot be overridden, so it is not necessary (nor allowed in PHP 8) to be final
            $methodCode->setPrefix("final");
        }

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