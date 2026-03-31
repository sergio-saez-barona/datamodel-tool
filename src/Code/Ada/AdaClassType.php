<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class AdaClassType extends EClassType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $this->generateTypeCode();

        $this->generateCreateFunction();
        $this->generateFinalize();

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
        $typeName = AdaHelper::getTypeName($this);
        $accessName = AdaHelper::getAccessName($this);
        $parentPackageName = AdaHelper::getPackageName($this->getPackage());
        $childPackageName = $parentPackageName . "." . $this->getName();
        $fileName = AdaHelper::getFileName($childPackageName);
        $root = CodeView::at("root");

        // --- Spec file (.ads) ---
        $specFile = $root->addAdsFile($fileName);
        CodeView::link($specFile, "spec-file");

        // With/use clauses for used types
        AdaHelper::generateImports($this, $specFile->at("withs"));

        // Root types need Ada.Finalization for Limited_Controlled
        if (!$this->getSuperType()) {
            $specFile->at("withs")->addWith("Ada.Finalization", true);
        }

        // Unchecked_Deallocation for Free procedure
        $specFile->at("withs")->addWith("Ada.Unchecked_Deallocation");

        $specPkg = $specFile->at("types")->addPackageSpec($childPackageName);
        CodeView::link($specPkg, "spec-public");

        $specPrivate = $specPkg->at("private");
        CodeView::link($specPrivate, "spec-private");

        // IDML description comment
        $specPkg->addCommentLine($this->generateText(false));

        // Public: opaque type declaration + access type
        if ($this->getSuperType()) {
            $parentType = AdaHelper::getTypeName($this->getParentClass());
            $abstract = $this->isAbstract() ? "abstract " : "";
            $specPkg->addTypeDecl($typeName, "{$abstract}new {$parentType} with private");
        } else {
            $abstract = $this->isAbstract() ? "abstract " : "";
            $specPkg->addTypeDecl($typeName, "{$abstract}new Limited_Controlled with private");
        }

        $specPkg->addTypeDecl($accessName, "access all {$typeName}'Class");

        // Container instantiations for this type
        $vecPkg = AdaHelper::getVectorPackageName($this->getName());
        $mapPkg = AdaHelper::getMapPackageName($this->getName());
        $specPkg->addGenericInstance("package", $vecPkg, "Ada.Containers.Vectors",
            ["Index_Type" => "Natural", "Element_Type" => $accessName]);
        $specPkg->addGenericInstance("package", $mapPkg, "Ada.Containers.Ordered_Maps",
            ["Key_Type" => "Unbounded_String", "Element_Type" => $accessName]);

        $specPkg->addEmptyLine();

        // Private: actual record definition with fields
        if ($this->getSuperType()) {
            $parentType = AdaHelper::getTypeName($this->getParentClass());
            $typeExt = $specPrivate->addTypeExtension($typeName, $parentType, $this->isAbstract());
            CodeView::link($typeExt, "record-fields");
        } else {
            // Root type extends Limited_Controlled
            $typeExt = $specPrivate->addTypeExtension($typeName, "Limited_Controlled", $this->isAbstract());
            CodeView::link($typeExt, "record-fields");
        }

        $specPrivate->addEmptyLine();

        // --- Body file (.adb) ---
        $bodyFile = $root->addAdbFile($fileName);
        CodeView::link($bodyFile, "body-file");

        $bodyPkg = $bodyFile->at("code")->addPackageBody($childPackageName);
        CodeView::link($bodyPkg, "body");

        // --- Template file for user code ---
        if ($this->hasUserCode()) {
            $templateFileName = $fileName . "-operations";
            $templateFile = $root->addAdbFile($templateFileName);
            CodeView::link($templateFile, "template-file");
            CodeView::link($templateFile->at("code"), "template-code");
        }
    }

    private function generateCreateFunction(): void
    {
        if ($this->isAbstract()) {
            return;
        }

        $typeName = AdaHelper::getTypeName($this);
        $accessName = AdaHelper::getAccessName($this);
        $createName = "Create_" . $this->getName();

        // Spec declaration
        $spec = CodeView::at("spec-public");
        $spec->addCommentLine("Creates a new instance of " . $this->getName());
        $spec->addFunction($createName)->setReturn($accessName);

        // Body implementation
        $body = CodeView::at("body");
        $body->addCommentLine("Creates a new instance of " . $this->getName());
        $func = $body->addFunction($createName, true);
        $func->setReturn($accessName);
        $func->addSentence("return new {$typeName}");

        // Free procedure for deallocation
        $freeName = "Free_" . $this->getName();
        $spec->addCommentLine("Deallocates an instance of " . $this->getName());
        $spec->addGenericInstance("procedure", $freeName, "Ada.Unchecked_Deallocation",
            ["Object" => $typeName, "Name" => $accessName]);
    }

    private function generateFinalize(): void
    {
        $typeName = AdaHelper::getTypeName($this);

        // Spec declaration: overriding procedure Finalize
        $spec = CodeView::at("spec-public");
        $spec->addCommentLine("Releases internal references");
        $proc = $spec->addProcedure("Finalize");
        $proc->addParameter("Self", "in out {$typeName}");

        // Body implementation
        $body = CodeView::at("body");
        $body->addCommentLine("Releases internal references");
        $proc = $body->addProcedure("Finalize", true);
        $proc->addParameter("Self", "in out {$typeName}");

        // Nullify all reference fields
        foreach ($this->getReferences() as $reference) {
            if ($reference->isDerived() || $reference->isRefinement()) {
                continue;
            }
            $fieldName = AdaHelper::getMemberName($reference);
            if ($reference->getCardinality()->getKind() == \ItiCps\Idmt\Model\CardinalityKind::Single) {
                $proc->addSentence("Self.{$fieldName} := null");
            } else {
                $proc->addCommentLine("TODO: Clear collection {$fieldName}");
            }
        }
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $accessName = AdaHelper::getAccessName($this);

        if ($cardinality instanceof SingleCardinality) {
            return $accessName;
        }

        if ($cardinality instanceof MapCardinality) {
            return AdaHelper::getMapPackageName($this->getName()) . ".Map";
        }

        return AdaHelper::getVectorPackageName($this->getName()) . ".Vector";
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }
        return "null";
    }
}
