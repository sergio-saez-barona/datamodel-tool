<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EReference;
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

    private function generateSetterCode(): void
    {
        $fieldName = AdaHelper::getFieldName($this);
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Parameter);
        $paramName = AdaHelper::getMemberName($this);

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
            if ($cardinality->getKind() == \ItiCps\Idmt\Model\CardinalityKind::Single) {
                $impl->addSentence("{$target}.{$fieldName} := null");
            } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
                $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
                $impl->addSentence("{$mapPkg}.Clear ({$target}.{$fieldName})");
            } else {
                $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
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

        $decl->addParameter("Key", "Unbounded_String");
        $impl->addParameter("Key", "Unbounded_String");

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->at("decls")->addVarDecl("Cursor", "{$mapPkg}.Cursor", "{$mapPkg}.Find ({$target}.{$fieldName}, Key)");
            $impl->addIf("{$mapPkg}.Has_Element (Cursor)")
                ->addSentence("return {$mapPkg}.Element (Cursor)");
            $impl->addSentence("return null");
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
            $decl->addParameter("Key", "Unbounded_String");
            $impl->addParameter("Key", "Unbounded_String");
            $impl->addSentence("{$mapPkg}.Insert ({$target}.{$fieldName}, Key, {$paramName})");
        } else {
            $target = $this->getTargetPrefix();
            $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
            $impl->addSentence("{$vecPkg}.Append ({$target}.{$fieldName}, {$paramName})");
        }
    }

    private function generateRemoveCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $fieldName = AdaHelper::getFieldName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("remove");

        $paramName = "Element";
        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $decl->addParameter("Key", "Unbounded_String");
            $impl->addParameter("Key", "Unbounded_String");
            $impl->addSentence("{$mapPkg}.Delete ({$target}.{$fieldName}, Key)");
        } else {
            $impl->addCommentLine("TODO: Vector remove by value");
        }
    }
}
