<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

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
use Ssaezba\DataModel\Support\Std;

trait AdaStructuralElementTrait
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

        // Spec declaration
        $spec = CodeView::at("spec-public");
        $spec->addEmptyLine();
    }

    private function generateField(): void
    {
        $fields = CodeView::at("record-fields");

        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $cardinality = $this->getCardinality();
        $fieldName = AdaHelper::getFieldName($this);
        $fieldType = $classifier->getTypeString($cardinality, TypeUsage::Member);

        $defaultValue = $this->getInitValue()?->getValue()
            ?? $classifier->getDefaultValue($cardinality);

        // CDML description comment
        $fields->addCommentLine($this->generateText());

        $value = (!empty($defaultValue) || $this->getInitValue() !== null) ? $defaultValue : null;
        if ($value !== null && $classifier->getFullName() === Std::EString) {
            $value = "To_Unbounded_String ($value)";
        }

        $fields->addVarDecl($fieldName, $fieldType, $value);
    }

    /**
     * Creates a subprogram declaration in the spec and returns the implementation in the body.
     * For derived members, the implementation goes to the template.
     */
    private function createAccessMethod(string $operation, bool $isFunction = false, string $returnType = ""): array
    {
        $methodName = AdaHelper::getMethodName($operation, $this);
        $isRef = ($this instanceof EReference);
        $isDerived = $this->isDerived();
        $memberName = AdaHelper::getMemberName($this);
        $kind = $isRef ? "reference" : "attribute";
        $cardinalityKind = $this->getCardinality()->getKind();
        $typeName = $this->getType()->getName();
        $collectionKind = ($cardinalityKind == CardinalityKind::Map) ? "map" : "list";

        // Comment
        $doc = match ($operation) {
            "get" => ($cardinalityKind == CardinalityKind::Single)
                ? "Returns {$kind} {$memberName}"
                : "Returns the {$collectionKind} of {$kind}s in {$memberName}",
            "set" => "Sets {$kind} {$memberName}",
            "unset" => ($cardinalityKind == CardinalityKind::Single)
                ? "Unsets {$kind} {$memberName}"
                : "Clears the {$collectionKind} of {$kind}s in {$memberName}",
            "find" => "Finds a {$typeName} in {$collectionKind} {$memberName}",
            "add" => "Adds a {$typeName} to the {$collectionKind} in {$memberName}",
            "remove" => "Removes a {$typeName} from the {$collectionKind} in {$memberName}",
            "delete" => "Deletes a {$typeName} from the {$collectionKind} in {$memberName}",
            default => "",
        };

        // Determine the container type name for the Self parameter
        // Singletons don't use Self — they access Instance directly
        $container = $this->getContainer();
        $isSingleton = ($container instanceof EClassType && $container->isSingleton());

        if ($isSingleton) {
            $selfType = "";
        } elseif ($container instanceof EClassType) {
            $selfType = AdaHelper::getTypeName($container);
        } elseif ($container instanceof ERecordType) {
            $selfType = AdaHelper::getRecordName($container);
        } else {
            $selfType = "";
        }

        // Spec declaration
        $spec = CodeView::at("spec-public");

        if (!empty($doc)) {
            $spec->addCommentLine($doc);
        }

        if ($isFunction) {
            $declMethod = $spec->addFunction($methodName);
            $declMethod->setReturn($returnType);
        } else {
            $declMethod = $spec->addProcedure($methodName);
        }

        // Add Self parameter for tagged types
        if (!empty($selfType)) {
            $selfMode = $isFunction ? "in" : "in out";
            $declMethod->addParameter("Self", $selfType, $selfMode);
        }

        // Body: for derived, generate 'is separate' stub; for normal, full implementation
        if ($isDerived) {
            // Separate stub in body
            $body = CodeView::at("body");
            if ($isFunction) {
                $stubMethod = $body->addFunction($methodName);
                $stubMethod->setReturn($returnType);
                $stubMethod->setSeparate(true);
            } else {
                $stubMethod = $body->addProcedure($methodName);
                $stubMethod->setSeparate(true);
            }
            if (!empty($selfType)) {
                $selfMode = $isFunction ? "in" : "in out";
                $stubMethod->addParameter("Self", $selfType, $selfMode);
            }

            // Actual implementation in template with 'separate' prefix
            $template = CodeView::at("template-code");
            $packageName = $this->getContainerPackageName();
            $template->addText("separate ({$packageName})");

            if (!empty($doc)) {
                $template->addCommentLine($doc);
            }

            if ($isFunction) {
                $implMethod = $template->addFunction($methodName, true);
                $implMethod->setReturn($returnType);
            } else {
                $implMethod = $template->addProcedure($methodName, true);
            }
            if (!empty($selfType)) {
                $selfMode = $isFunction ? "in" : "in out";
                $implMethod->addParameter("Self", $selfType, $selfMode);
            }
        } else {
            // Normal: full implementation in body
            $impl = CodeView::at("body");

            if (!empty($doc)) {
                $impl->addCommentLine($doc);
            }

            if ($isFunction) {
                $implMethod = $impl->addFunction($methodName, true);
                $implMethod->setReturn($returnType);
            } else {
                $implMethod = $impl->addProcedure($methodName, true);
            }
            if (!empty($selfType)) {
                $selfMode = $isFunction ? "in" : "in out";
                $implMethod->addParameter("Self", $selfType, $selfMode);
            }
        }

        return [$declMethod, $implMethod];
    }

    /**
     * Returns the full Ada package name for the container classifier
     */
    private function getContainerPackageName(): string
    {
        $container = $this->getContainer();
        $parentPackageName = AdaHelper::getPackageName($container->getPackage());

        if ($container instanceof EClassType && !AdaHelper::isSplitPackages() && !$container->isSingleton()) {
            return $parentPackageName;
        }

        return $parentPackageName . "." . $container->getName();
    }

    /**
     * Returns 'Instance' for singletons, 'Self' otherwise
     */
    private function getTargetPrefix(): string
    {
        $container = $this->getContainer();
        if ($container instanceof EClassType && $container->isSingleton()) {
            return "Instance";
        }
        return "Self";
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
        $getter = AdaHelper::getMethodName("get", $indexAttribute);
        // Records are not tagged types: their accessors use the call notation
        $value = ($this->getType()->getClassifier() instanceof ERecordType)
            ? "{$getter} ({$element})" : "{$element}.{$getter}";
        $indexClassifier = $indexAttribute->getType()->getClassifier();
        if ($indexClassifier->getKind() == \Ssaezba\DataModel\Model\ClassifierKind::EnumType) {
            return "To_Ident ({$value})";
        }

        return $value;
    }
}
