<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\Permission;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;

trait CppStructuralElementTrait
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

        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberName = CppHelper::getMemberName($this);
        if ($this instanceof CppReference) {
            // Containment is owned (shared_ptr), the rest of references are weak_ptr
            $memberType = $this->getMemberTypeString();
            $defaultValue = $this->isOwning() ? $classifier->getDefaultValue($this->getCardinality()) : "";
        } else {
            $memberType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Member);
            $defaultValue = $this->getInitValue()?->getValue()
                ?? $classifier->getDefaultValue($this->getCardinality());
        }

        $members->addCommentLine($this->generateText());
        $value = ($defaultValue !== "") ? $defaultValue : null;
        $members->addMember($memberName, $memberType, $value);
    }

    /**
     * Creates a method declaration in the header and returns the implementation method in the source.
     * For derived/refined members, the implementation goes to the template file instead.
     */
    private function createAccessMethod(string $operation): array
    {
        $methodName = CppHelper::getMethodName($operation, $this);
        $className = $this->getContainer()->getName();
        $memberName = CppHelper::getMemberName($this);
        $isRef = ($this instanceof EReference);
        $isDerived = $this->isDerived();
        $kind = $isRef ? "reference" : "attribute";
        $cardinalityKind = $this->getCardinality()->getKind();
        $typeName = $this->getType()->getName();
        $collectionKind = ($cardinalityKind == CardinalityKind::Map) ? "map" : "list";

        // Comment for the declaration and implementation
        $doc = match ($operation) {
            "get" => ($cardinalityKind == CardinalityKind::Single)
                ? "Returns {$kind} #{$memberName}"
                : "Returns the {$collectionKind} of {$kind}s in #{$memberName}",
            "set" => "Sets {$kind} #{$memberName}",
            "unset" => ($cardinalityKind == CardinalityKind::Single)
                ? "Unsets {$kind} #{$memberName}"
                : "Clears the {$collectionKind} of {$kind}s in #{$memberName}",
            "find" => "Finds a #{$typeName} in {$collectionKind} #{$memberName}, nullptr otherwise",
            "add" => "Adds a #{$typeName} to the {$collectionKind} in #{$memberName}",
            "remove" => "Removes a #{$typeName} from the {$collectionKind} in #{$memberName}",
            "delete" => "Deletes a #{$typeName} from the {$collectionKind} in #{$memberName}",
            default => "",
        };

        // Declaration in header
        $decl = CodeView::at("class.methods.public");
        if (!empty($doc)) {
            $decl->addCommentBlock($doc, true);
        }
        $declMethod = $decl->addMethod($methodName);
        if ($isDerived) {
            $declMethod->setReturn("virtual");
        }

        // Implementation: in template-code for derived, in impl for normal
        $implPlace = $isDerived ? "template-code" : "impl";
        $impl = CodeView::at($implPlace);
        if (!empty($doc)) {
            $impl->addCommentBlock($doc, true);
        }
        $implMethod = $impl->addMethod("{$className}::{$methodName}", true);

        return [$declMethod, $implMethod];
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
        $getter = CppHelper::getMethodName("get", $indexAttribute);
        // Records are values, classes are pointers
        $value = ($this->getType()->getClassifier() instanceof ERecordType)
            ? "{$element}.{$getter}()" : "{$element}->{$getter}()";
        $indexClassifier = $indexAttribute->getType()->getClassifier();
        if ($indexClassifier->getKind() == \Ssaezba\DataModel\Model\ClassifierKind::EnumType) {
            return CppHelper::getEnumName($indexClassifier) . "Enum::toIdent({$value})";
        }

        return $value;
    }
}
