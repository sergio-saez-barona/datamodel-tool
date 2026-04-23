<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\ReferenceRelationship;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;

class AdaReference extends EReference implements CodeEntityInterface
{
    use AdaStructuralElementTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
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
        $returnType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Return);
        $fieldName = AdaHelper::getFieldName($this);

        [$decl, $impl] = $this->createAccessMethod("get", true, $returnType);

        if ($this->isRefinement()) {
            $refinedMethod = AdaHelper::getMethodName("get", $this->findRefinedReference());
            $target = $this->getTargetPrefix();
            $impl->addSentence("return {$returnType} ({$refinedMethod} ({$target}))");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->addSentence("return {$target}.{$fieldName}");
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
        $paramType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Parameter);
        $paramName = AdaHelper::getParamName($this);

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isRefinement()) {
            $refinedMethod = AdaHelper::getMethodName("set", $this->findRefinedReference());
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$refinedMethod} ({$target}, {$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$fieldName} := {$paramName}");

            // Set target back-reference
            $targetSetMethod = $this->getTargetMethodName("set");
            if ($targetSetMethod) {
                $impl->addSentence("{$targetSetMethod} ({$paramName}.all, {$target}'Access)");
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
            $impl->addSentence("{$refinedMethod} ({$target})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $targetUnsetMethod = $this->getTargetMethodName("unset");

            if ($cardinality->getKind() == \ItiCps\Idmt\Model\CardinalityKind::Single) {
                if ($targetUnsetMethod) {
                    $impl->addIf("{$target}.{$fieldName} /= null")
                        ->addSentence("{$targetUnsetMethod} ({$target}.{$fieldName}.all)");
                }
                $impl->addSentence("{$target}.{$fieldName} := null");
            } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
                $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
                if ($targetUnsetMethod) {
                    $forCode = $impl->addFor("Cursor", "{$mapPkg}.Iterate ({$target}.{$fieldName})");
                    $forCode->addSentence("{$targetUnsetMethod} ({$mapPkg}.Element (Cursor).all)");
                }
                $impl->addSentence("{$mapPkg}.Clear ({$target}.{$fieldName})");
            } else {
                $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
                if ($targetUnsetMethod) {
                    $forCode = $impl->addFor("Elem", "{$target}.{$fieldName}");
                    $forCode->addSentence("{$targetUnsetMethod} (Elem.all)");
                }
                $impl->addSentence("{$vecPkg}.Clear ({$target}.{$fieldName})");
            }
        }
    }

    private function generateFindCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Return);
        $fieldName = AdaHelper::getFieldName($this);
        $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());

        [$decl, $impl] = $this->createAccessMethod("find", true, $returnType);

        $decl->addParameter("Key", "String");
        $impl->addParameter("Key", "String");

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->at("decls")->addVarDecl("Cursor", "{$mapPkg}.Cursor", "{$mapPkg}.Find ({$target}.{$fieldName}, Key)");
            $ifCode = $impl->addIf("{$mapPkg}.Has_Element (Cursor)");
            $ifCode->addSentence("return {$mapPkg}.Element (Cursor)");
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
        } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $usedIndex = $cardinality->getUsedIndex();

            $decl->addParameter("Key", "String", "", "", true);
            $impl->addParameter("Key", "String", "", "", true);

            if (!empty($usedIndex)) {
                $indexMethod = $this->getIndexMethodName();
                $impl->at("decls")->addVarDecl("Actual_Key", "constant String",
                    "(if Key /= \"\" then Key else {$indexMethod} ({$paramName}.all))");
                $impl->addSentence("{$mapPkg}.Include ({$target}.{$fieldName}, Actual_Key, {$paramName})");
            } else {
                $impl->addSentence("{$mapPkg}.Include ({$target}.{$fieldName}, Key, {$paramName})");
            }

            // Set target back-reference
            $targetSetMethod = $this->getTargetMethodName("set");
            if ($targetSetMethod) {
                $impl->addSentence("{$targetSetMethod} ({$paramName}.all, {$target}'Access)");
            }
        } else {
            $target = $this->getTargetPrefix();
            $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
            $impl->addSentence("{$vecPkg}.Append ({$target}.{$fieldName}, {$paramName})");

            // Set target back-reference
            $targetSetMethod = $this->getTargetMethodName("set");
            if ($targetSetMethod) {
                $impl->addSentence("{$targetSetMethod} ({$paramName}.all, {$target}'Access)");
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
        } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $decl->addParameter("Key", "String");
            $impl->addParameter("Key", "String");

            // Unlink target back-reference before removing
            $targetUnsetMethod = $this->getTargetMethodName("unset");
            if ($targetUnsetMethod) {
                $impl->at("decls")->addVarDecl("Elem", $mapPkg . ".Constant_Reference_Type",
                    "{$mapPkg}.Constant_Reference ({$target}.{$fieldName}, Key)");
                $impl->addSentence("{$targetUnsetMethod} (Elem.Element.all)");
            }

            $impl->addSentence("{$mapPkg}.Delete ({$target}.{$fieldName}, Key)");
        } else {
            $target = $this->getTargetPrefix();
            $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
            $decl->addParameter("Index", "Natural");
            $impl->addParameter("Index", "Natural");

            // Unlink target back-reference before removing
            $targetUnsetMethod = $this->getTargetMethodName("unset");
            if ($targetUnsetMethod) {
                $impl->addSentence("{$targetUnsetMethod} ({$vecPkg}.Element ({$target}.{$fieldName}, Index).all)");
            }

            $impl->addSentence("{$vecPkg}.Delete ({$target}.{$fieldName}, Index)");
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
            $impl->addSentence("{$refinedMethod} ({$target}, {$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $indexMethodName = $this->getIndexMethodName();
            $removeMethodName = AdaHelper::getMethodName("remove", $this);
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$removeMethodName} ({$target}, {$indexMethodName} ({$paramName}.all))");
        }
    }
}
