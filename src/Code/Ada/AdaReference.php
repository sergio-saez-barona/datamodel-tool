<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Model\Visibility;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\AppSupport\Utilities\Str;
use Ssaezba\DataModel\Model\ERecordType;

class AdaReference extends EReference implements CodeEntityInterface
{
    use AdaStructuralElementTrait;

    /** @var array<string, bool> Reference access types already declared, by container and referenced class */
    private static array $declaredRefs = [];

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Package with the map instantiated for this reference. It is instantiated in the unit of the
     * class that has the reference: the referenced unit only has a limited with clause
     */
    public function getMapPackage(): string
    {
        return AdaHelper::getMemberName($this) . "_Maps";
    }

    public function getVectorPackage(): string
    {
        return AdaHelper::getMemberName($this) . "_Vectors";
    }

    /**
     * Containment references own the referenced objects: they are freed with the container
     */
    public function isOwning(): bool
    {
        return $this->getRelationKind() == ReferenceRelationship::Containment;
    }

    /**
     * Type of the member and of the getter: access type or container of access types
     */
    public function getMemberTypeString(): string
    {
        return match ($this->getCardinality()->getKind()) {
            \Ssaezba\DataModel\Model\CardinalityKind::Single => $this->getRefTypeName(),
            \Ssaezba\DataModel\Model\CardinalityKind::Map => $this->getMapPackage() . ".Map",
            default => $this->getVectorPackage() . ".Vector",
        };
    }

    /**
     * Type of the accessors: the access type of the referenced class (qualified) or the container
     */
    public function getApiTypeString(): string
    {
        return ($this->getCardinality()->getKind() == \Ssaezba\DataModel\Model\CardinalityKind::Single)
            ? $this->getApiAccess() : $this->getMemberTypeString();
    }

    /**
     * Access type of the unit for the referenced class. The referenced unit only has a limited with
     * clause: its access type cannot be used in a component or to instantiate a container
     */
    public function getRefTypeName(): string
    {
        return Str::pascal($this->getTypeClass()->getName()) . "_Ref_Access";
    }

    /**
     * Access type of the referenced class, as seen by the users of the accessors
     */
    private function getApiAccess(): string
    {
        return AdaHelper::getQualifiedAccessName($this->getTypeClass());
    }

    private function generateContainerInstances(): void
    {
        $spec = CodeView::at("spec-public");
        $key = $this->getContainer()->getFullName() . ">" . $this->getTypeClass()->getFullName();
        if (!isset(self::$declaredRefs[$key])) {
            self::$declaredRefs[$key] = true;
            $spec->addTypeDecl($this->getRefTypeName(), "access all " . AdaHelper::getUnitName($this->getTypeClass())
                . "." . AdaHelper::getTypeName($this->getTypeClass()) . "'Class");
        }
        $access = $this->getRefTypeName();
        switch ($this->getCardinality()->getKind()) {
            case \Ssaezba\DataModel\Model\CardinalityKind::Map:
                $spec->addGenericInstance("package", $this->getMapPackage(), "Ada.Containers.Indefinite_Ordered_Maps",
                    ["Key_Type" => "String", "Element_Type" => $access]);
                break;
            case \Ssaezba\DataModel\Model\CardinalityKind::Array:
                $spec->addGenericInstance("package", $this->getVectorPackage(), "Ada.Containers.Vectors",
                    ["Index_Type" => AdaHelper::getIndexTypeName(), "Element_Type" => $access]);
                break;
        }
    }

    /**
     * A transient class can contain serializable objects, but it is not an EClass: it cannot be their eContainer
     */
    private function linksEContainer(): bool
    {
        return $this->getType()->getClassifier()->isSerializable() && $this->getContainer()->isSerializable();
    }

    public function generateCode(): void
    {
        $this->generateContainerInstances();
        if (!$this->isDerived() && !$this->isRefinement()) {
            $this->generateField();
        }

        if ($this->getVisibility() != Visibility::Internal) {
            $this->generateAccessMethods();
        }
    }

    private function generateGetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $this->getApiTypeString();
        $fieldName = AdaHelper::getFieldName($this);
        [$decl, $impl] = $this->createAccessMethod("get", true, $returnType);

        if ($this->isRefinement()) {
            $refinedMethod = AdaHelper::getMethodName("get", $this->findRefinedReference());
            $target = $this->getTargetPrefix();
            $impl->addSentence("return {$returnType} ({$target}.{$refinedMethod})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("return (raise Program_Error with \"To be implemented\")");
        } else {
            $target = $this->getTargetPrefix();
            $impl->addSentence($this->getCardinality()->getKind() == \Ssaezba\DataModel\Model\CardinalityKind::Single
                ? "return {$this->getApiAccess()} ({$target}.{$fieldName})"
                : "return {$target}.{$fieldName}");
        }
    }

    /**
     * Returns the counterpart set/unset method name if this reference has a target, null otherwise
     */
    private function getTargetMethodName(string $operation): ?string
    {
        $target = $this->getTarget();
        if (empty($target)) {
            return null;
        }

        $relation = $this->getRelationKind();
        if ($relation != ReferenceRelationship::Containment && $relation != ReferenceRelationship::Owner) {
            return null;
        }

        $counterpart = $this->getTypeClass()->findReference($target);
        return AdaHelper::getMethodName($operation, $counterpart);
    }

    private function generateSetterCode(): void
    {
        $fieldName = AdaHelper::getFieldName($this);
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $this->getApiTypeString();
        $paramName = AdaHelper::getParamName($this);

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isRefinement()) {
            $refinedMethod = AdaHelper::getMethodName("set", $this->findRefinedReference());
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$refinedMethod} ({$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$fieldName} := {$this->getRefTypeName()} ({$paramName})");

            // Set target back-reference
            $targetSetMethod = $this->getTargetMethodName("set");
            if ($targetSetMethod) {
                $impl->addSentence("{$paramName}.{$targetSetMethod} ({$target}'Unchecked_Access)");
            }
            if ($this->isOwning() && $this->linksEContainer()) {
                $impl->addSentence("{$paramName}.Set_E_Container ({$target}'Unchecked_Access)");
            }
        }
    }

    private function generateUnsetCode(): void
    {
        $fieldName = AdaHelper::getFieldName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("unset");

        if ($this->isRefinement()) {
            $refinedMethod = AdaHelper::getMethodName("unset", $this->findRefinedReference());
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$refinedMethod}");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $targetUnsetMethod = $this->getTargetMethodName("unset");

            if ($cardinality->getKind() == \Ssaezba\DataModel\Model\CardinalityKind::Single) {
                if ($targetUnsetMethod) {
                    $impl->addIf("{$target}.{$fieldName} /= null")
                        ->addSentence("{$target}.{$fieldName}.{$targetUnsetMethod}");
                }
                $impl->addSentence("{$target}.{$fieldName} := null");
            } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
                $mapPkg = $this->getMapPackage();
                if ($targetUnsetMethod) {
                                        $impl->addText("for Element of {$target}.{$fieldName} loop");
                    $impl->addTab();
                    $impl->addSentence("Element.{$targetUnsetMethod}");
                    $impl->addUntab();
                    $impl->addText("end loop;");
                }
                $impl->addSentence("{$target}.{$fieldName}.Clear");
            } else {
                $vecPkg = $this->getVectorPackage();
                if ($targetUnsetMethod) {
                    $impl->addText("for Element of {$target}.{$fieldName} loop");
                    $impl->addTab();
                    $impl->addSentence("Element.{$targetUnsetMethod}");
                    $impl->addUntab();
                    $impl->addText("end loop;");
                }
                $impl->addSentence("{$target}.{$fieldName}.Clear");
            }
        }
    }

    private function generateFindCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Return);
        $fieldName = AdaHelper::getFieldName($this);
        $mapPkg = $this->getMapPackage();

        [$decl, $impl] = $this->createAccessMethod("find", true, $returnType);

        $decl->addParameter("Key", "String");
        $impl->addParameter("Key", "String");

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("return (raise Program_Error with \"To be implemented\")");
        } else {
            $target = $this->getTargetPrefix();
            $ifCode = $impl->addIf("{$target}.{$fieldName}.Contains (Key)");
            $ifCode->addSentence("return {$this->getApiAccess()} ({$target}.{$fieldName}.Element (Key))");
            $ifCode->at("else")->addSentence("return null");
        }
    }

    private function generateAddCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $fieldName = AdaHelper::getFieldName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("add");

        $paramName = "Element";
        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("null");
        } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = $this->getMapPackage();
            $usedIndex = $cardinality->getUsedIndex();

            $decl->addParameter("Key", "String", "", "", true);
            $impl->addParameter("Key", "String", "", "", true);

            if (!empty($usedIndex)) {
                $indexKey = $this->getIndexKeyExpression($paramName);
                $impl->at("decls")->addVarDecl("Actual_Key", "constant String",
                    "(if Key /= \"\" then Key else {$indexKey})");
                $impl->addSentence("{$target}.{$fieldName}.Include (Actual_Key, {$this->getRefTypeName()} ({$paramName}))");
            } else {
                $impl->addSentence("{$target}.{$fieldName}.Include (Key, {$this->getRefTypeName()} ({$paramName}))");
            }

            // Set target back-reference
            $targetSetMethod = $this->getTargetMethodName("set");
            if ($targetSetMethod) {
                $impl->addSentence("{$paramName}.{$targetSetMethod} ({$target}'Unchecked_Access)");
            }
            if ($this->isOwning() && $this->linksEContainer()) {
                $impl->addSentence("{$paramName}.Set_E_Container ({$target}'Unchecked_Access)");
            }
        } else {
            $target = $this->getTargetPrefix();
            $vecPkg = $this->getVectorPackage();
            $impl->addSentence("{$target}.{$fieldName}.Append ({$this->getRefTypeName()} ({$paramName}))");

            // Set target back-reference
            $targetSetMethod = $this->getTargetMethodName("set");
            if ($targetSetMethod) {
                $impl->addSentence("{$paramName}.{$targetSetMethod} ({$target}'Unchecked_Access)");
            }
            if ($this->isOwning() && $this->linksEContainer()) {
                $impl->addSentence("{$paramName}.Set_E_Container ({$target}'Unchecked_Access)");
            }
        }
    }

    private function generateRemoveCode(): void
    {
        $fieldName = AdaHelper::getFieldName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("remove");

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("null");
        } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = $this->getMapPackage();
            $decl->addParameter("Key", "String");
            $impl->addParameter("Key", "String");

            // Unlink target back-reference before removing
            $targetUnsetMethod = $this->getTargetMethodName("unset");
            if ($targetUnsetMethod) {
                $impl->addIf("{$target}.{$fieldName}.Contains (Key)")
                    ->addSentence("{$target}.{$fieldName}.Element (Key).{$targetUnsetMethod}");
            }

            $impl->addSentence("{$target}.{$fieldName}.Exclude (Key)");
        } else {
            $target = $this->getTargetPrefix();
            $vecPkg = $this->getVectorPackage();
            $decl->addParameter("Index", AdaHelper::getIndexTypeName());
            $impl->addParameter("Index", AdaHelper::getIndexTypeName());

            // Unlink target back-reference before removing
            $targetUnsetMethod = $this->getTargetMethodName("unset");
            if ($targetUnsetMethod) {
                $impl->addSentence("{$target}.{$fieldName}.Element (Index).{$targetUnsetMethod}");
            }

            $impl->addSentence("{$target}.{$fieldName}.Delete (Index)");
        }
    }

    private function generateDeleteCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);

        [$decl, $impl] = $this->createAccessMethod("delete");

        $paramName = "Element";
        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isRefinement()) {
            $refinedMethod = AdaHelper::getMethodName("delete", $this->findRefinedReference());
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$refinedMethod} ({$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("null");
        } else {
            $indexKey = $this->getIndexKeyExpression($paramName);
            $removeMethodName = AdaHelper::getMethodName("remove", $this);
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$removeMethodName} ({$indexKey})");
        }
    }
}
