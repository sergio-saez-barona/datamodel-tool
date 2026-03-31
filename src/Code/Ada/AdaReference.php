<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\SingleCardinality;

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
        $fieldName = AdaHelper::getMemberName($this);

        if (!$this->isRefinement() && !$this->isDerived()) {
            // Normal getter: expression function in spec
            $methodName = AdaHelper::getMethodName("get", $this);
            $spec = CodeView::at("spec-public");

            // Comment
            $spec->addCommentLine("Returns reference " . AdaHelper::getMemberName($this));

            $container = $this->getContainer();
            if ($container instanceof \ItiCps\Idmt\Model\EClassType) {
                $selfType = AdaHelper::getTypeName($container);
            } elseif ($container instanceof \ItiCps\Idmt\Model\EDataType) {
                $selfType = AdaHelper::getRecordName($container);
            } else {
                $selfType = "";
            }

            $func = $spec->addFunction($methodName);
            $func->setReturn($returnType);
            if (!empty($selfType)) {
                $func->addParameter("Self", $selfType, "in");
            }
            $func->setExpression("Self.{$fieldName}");
        } else {
            // Refinement or derived: need declaration + body
            [$decl, $impl] = $this->createAccessMethod("get", true, $returnType);

            if ($this->isRefinement()) {
                $refinedMethod = AdaHelper::getMethodName("get", $this->findRefinedReference());
                $impl->addSentence("return {$returnType} ({$refinedMethod} (Self))");
            } else {
                $impl->addCommentLine("TODO: To be implemented");
                $impl->addSentence("raise Program_Error");
            }
        }
    }

    private function generateSetterCode(): void
    {
        $fieldName = AdaHelper::getMemberName($this);
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Parameter);
        $paramName = AdaHelper::getMemberName($this);

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isRefinement()) {
            $refinedMethod = AdaHelper::getMethodName("set", $this->findRefinedReference());
            $impl->addSentence("{$refinedMethod} (Self, {$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $impl->addSentence("Self.{$fieldName} := {$paramName}");
        }
    }

    private function generateUnsetCode(): void
    {
        $fieldName = AdaHelper::getMemberName($this);

        [$decl, $impl] = $this->createAccessMethod("unset");

        if ($this->isRefinement()) {
            $refinedMethod = AdaHelper::getMethodName("unset", $this->findRefinedReference());
            $impl->addSentence("{$refinedMethod} (Self)");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $impl->addSentence("Self.{$fieldName} := null");
        }
    }

    private function generateFindCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Return);
        $fieldName = AdaHelper::getMemberName($this);
        $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());

        [$decl, $impl] = $this->createAccessMethod("find", true, $returnType);

        $decl->addParameter("Key", "Unbounded_String");
        $impl->addParameter("Key", "Unbounded_String");

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $impl->at("decls")->addVarDecl("Cursor", "{$mapPkg}.Cursor", "{$mapPkg}.Find (Self.{$fieldName}, Key)");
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
        $fieldName = AdaHelper::getMemberName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("add");

        $paramName = "Element";
        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $decl->addParameter("Key", "Unbounded_String");
            $impl->addParameter("Key", "Unbounded_String");
            $impl->addSentence("{$mapPkg}.Insert (Self.{$fieldName}, Key, {$paramName})");
        } else {
            $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
            $impl->addSentence("{$vecPkg}.Append (Self.{$fieldName}, {$paramName})");
        }
    }

    private function generateRemoveCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $fieldName = AdaHelper::getMemberName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("remove");

        $paramName = "Element";
        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $decl->addParameter("Key", "Unbounded_String");
            $impl->addParameter("Key", "Unbounded_String");
            $impl->addSentence("{$mapPkg}.Delete (Self.{$fieldName}, Key)");
        } else {
            $impl->addCommentLine("TODO: Vector remove by value");
        }
    }
}
