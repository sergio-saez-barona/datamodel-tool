<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Support\Facades\Log;

class AdaDataType extends EDataType implements CodeClassifierInterface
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

        foreach ($this->getOperations() as $operation) {
            $operation->generateCode();
        }
    }

    private function generateTypeCode(): void
    {
        $typeName = AdaHelper::getRecordName($this);
        $parentPackageName = AdaHelper::getPackageName($this->getPackage());
        $childPackageName = $parentPackageName . "." . $this->getName();
        $fileName = AdaHelper::getFileName($childPackageName);
        $root = CodeView::at("root");

        // --- Spec file (.ads) ---
        $specFile = $root->addAdsFile($fileName);
        CodeView::link($specFile, "spec-file");

        // With/use clauses for used types
        AdaHelper::generateImports($this, $specFile->at("withs"));

        $specPkg = $specFile->at("types")->addPackageSpec($childPackageName);
        CodeView::link($specPkg, "spec-public");

        $specPrivate = $specPkg->at("private");
        CodeView::link($specPrivate, "spec-private");

        // IDML description comment
        $specPkg->addCommentLine($this->generateText(false));

        // Public: opaque type declaration + container instantiations
        $specPkg->addTypeDecl($typeName, "private");

        $vecPkg = AdaHelper::getVectorPackageName($this->getName());
        $mapPkg = AdaHelper::getMapPackageName($this->getName());
        $specPkg->addGenericInstance("package", $vecPkg, "Ada.Containers.Vectors",
            ["Index_Type" => "Natural", "Element_Type" => $typeName]);
        $specPkg->addGenericInstance("package", $mapPkg, "Ada.Containers.Ordered_Maps",
            ["Key_Type" => "Unbounded_String", "Element_Type" => $typeName]);

        $specPkg->addEmptyLine();

        // Private: actual record with fields
        $recordCode = $specPrivate->addRecord($typeName);
        CodeView::link($recordCode, "record-fields");
        $specPrivate->addEmptyLine();

        // --- Body file (.adb) ---
        $bodyFile = $root->addAdbFile($fileName);
        CodeView::link($bodyFile, "body-file");

        $bodyPkg = $bodyFile->at("code")->addPackageBody($childPackageName);
        CodeView::link($bodyPkg, "body");

        // --- Template file for user code ---
        if ($this->hasUserCode()) {
            if ((AdaHelper::isSplitPackages() || is_null(CodeView::getPlace("root-template-file", true)))) {
                $templateFileName = $fileName . "-operations";
                $templateFile = $root->addAdaSeparateFile($templateFileName);

                if (!AdaHelper::isSplitPackages()) {
                    CodeView::link($templateFile, "root-template-file");
                    CodeView::link($templateFile->at("code"), "root-template-code");
                }
                CodeView::link($templateFile, "template-file");
                CodeView::link($templateFile->at("code"), "template-code");
            }
        }
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $typeName = AdaHelper::getRecordName($this);

        if ($cardinality instanceof SingleCardinality) {
            return $typeName;
        }

        if ($cardinality instanceof MapCardinality) {
            return AdaHelper::getMapPackageName($this->getName()) . ".Map";
        }

        return AdaHelper::getVectorPackageName($this->getName()) . ".Vector";
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        return "";
    }
}
