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
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\AppSupport\Utilities\Str;
use Ssaezba\AppSupport\Support\Facades\Log;

class AdaRecordType extends ERecordType implements CodeClassifierInterface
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

        if (AdaHelper::isSplitPackages()) {
            $packageName = $parentPackageName . "." . Str::pascal($this->getName());
        } else {
            $packageName = $parentPackageName;
        }

        $fileName = AdaHelper::getFileName($packageName);
        $root = CodeView::at("root");

        // --- Spec file (.ads) ---
        if (AdaHelper::isSplitPackages()) {
            $specFile = $root->addAdsFile($fileName);
            CodeView::link($specFile, "spec-file");

            AdaHelper::generateImports($this, $specFile->at("withs"));

            $specPkg = $specFile->at("types")->addPackageSpec($packageName);
            CodeView::link($specPkg, "spec-public");

            $specPrivate = $specPkg->at("private");
            CodeView::link($specPrivate, "spec-private");
        } else {
            $specFile = CodeView::at("root-spec-file");
            AdaHelper::generateImports($this, $specFile->at("withs"));

            $specPkg = CodeView::at("root-spec-public");
            $specPrivate = CodeView::at("root-spec-private");
            CodeView::link($specPkg, "spec-public");
            CodeView::link($specPrivate, "spec-private");
        }

        // CDML description comment
        $specPkg->addCommentLine($this->generateText(false));

        // Public: opaque type declaration + container instantiations
        $specPkg->addTypeDecl($typeName, "private");

        $vecPkg = AdaHelper::getVectorPackageName($this->getName());
        $mapPkg = AdaHelper::getMapPackageName($this->getName());
        $specPkg->addGenericInstance("package", $vecPkg, "Ada.Containers.Vectors",
            ["Index_Type" => "Natural", "Element_Type" => $typeName]);
        $specPkg->addGenericInstance("package", $mapPkg, "Ada.Containers.Indefinite_Ordered_Maps",
            ["Key_Type" => "String", "Element_Type" => $typeName]);

        $specPkg->addEmptyLine();

        // Private: actual record with fields
        $recordCode = $specPrivate->addRecord($typeName);
        CodeView::link($recordCode, "record-fields");
        $specPrivate->addEmptyLine();

        // --- Body file (.adb) ---
        if (AdaHelper::isSplitPackages()) {
            $bodyFile = $root->addAdbFile($fileName);
            $bodyPkg = $bodyFile->at("code")->addPackageBody($packageName);
        } else {
            $bodyFile = CodeView::at("root-body-file");
            $bodyPkg = CodeView::at("root-body");
        }
        CodeView::link($bodyFile, "body-file");
        CodeView::link($bodyPkg, "body");

        // --- Template file for user code ---        // --- Template file for user code ---
        if ($this->hasUserCode()) {
            if ((AdaHelper::isSplitPackages() || is_null(CodeView::getPlace("root-template-file", true)))) {
                $templateFileName = $fileName . "-operations";
                $templateFile = $root->addAdaSeparateFile($templateFileName, "", true, false);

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
