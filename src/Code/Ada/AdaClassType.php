<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\ElementCardinality;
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
            $specPkg->addTypeDecl($typeName, "{$abstract}tagged private");
        }

        $specPkg->addTypeDecl($accessName, "access all {$typeName}'Class");
        $specPkg->addEmptyLine();

        // Private: actual record definition with fields
        if ($this->getSuperType()) {
            $parentType = AdaHelper::getTypeName($this->getParentClass());
            $typeExt = $specPrivate->addTypeExtension($typeName, $parentType, $this->isAbstract());
            CodeView::link($typeExt, "record-fields");
        } else {
            $recordCode = $specPrivate->addRecord($typeName, true, $this->isAbstract());
            CodeView::link($recordCode, "record-fields");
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

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $accessName = AdaHelper::getAccessName($this);

        if ($cardinality instanceof SingleCardinality) {
            return $accessName;
        }

        return $accessName;
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }
        return "null";
    }
}
