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
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\AppSupport\Utilities\Str;
use Ssaezba\AppSupport\Support\Facades\Log;

class AdaClassType extends EClassType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if ($this->isSingleton()) {
            $this->generateSingletonCode();
        } else {
            $this->generateTypeCode();
            $this->generateCreateFunction();
            $this->generateInitializationCode();
            $this->generateFinalize();
        }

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

    private function generateSingletonCode(): void
    {
        $typeName = AdaHelper::getTypeName($this);
        $parentPackageName = AdaHelper::getPackageName($this->getPackage());
        $packageName = $parentPackageName . "." . Str::pascal($this->getName());
        $fileName = AdaHelper::getFileName($packageName);
        $root = CodeView::at("root");

        // --- Spec file (.ads) --- only subprogram declarations, no type visible
        $specFile = $root->addAdsFile($fileName);
        CodeView::link($specFile, "spec-file");

        AdaHelper::generateImports($this, $specFile->at("withs"), false);

        $specPkg = $specFile->at("types")->addPackageSpec($packageName);
        CodeView::link($specPkg, "spec-public");

        // CDML description comment
        $specPkg->addCommentLine($this->generateText(false) . " (singleton)");
        $specPkg->addEmptyLine();

        // No type declaration in spec — access methods will be package-level

        // --- Body file (.adb) --- type + instance + implementations
        $bodyFile = $root->addAdbFile($fileName);
        CodeView::link($bodyFile, "body-file");

        $bodyPkg = $bodyFile->at("code")->addPackageBody($packageName);
        CodeView::link($bodyPkg, "body");

        // Internal type declaration in body
        $bodyPkg->addCommentLine("Internal singleton type");
        if ($this->getSuperType()) {
            $parentType = AdaHelper::getTypeName($this->getParentClass());
            $typeExt = $bodyPkg->addTypeExtension($typeName, $parentType);
            CodeView::link($typeExt, "record-fields");
        } else {
            $recordCode = $bodyPkg->addRecord($typeName);
            CodeView::link($recordCode, "record-fields");
        }

        $bodyPkg->addEmptyLine();

        // The singleton instance
        $bodyPkg->addCommentLine("Singleton instance");
        $bodyPkg->addVarDecl("Instance", $typeName);
        $bodyPkg->addEmptyLine();

        // --- Template file for user code ---
        if ($this->hasUserCode()) {
            $templateFileName = $fileName . "-operations";
            $templateFile = $root->addAdaSeparateFile($templateFileName, "", true, false);
            CodeView::link($templateFile, "template-file");
            CodeView::link($templateFile->at("code"), "template-code");
        }
    }

    private function generateTypeCode(): void
    {
        $typeName = AdaHelper::getTypeName($this);
        $accessName = AdaHelper::getAccessName($this);
        $parentPackageName = AdaHelper::getPackageName($this->getPackage());

        if (AdaHelper::isSplitPackages()) {
            $packageName = $parentPackageName . "." . Str::pascal($this->getName());
        } else {
            $packageName = $parentPackageName;
        }

        $root = CodeView::at("root");

        $fileName = AdaHelper::getFileName($packageName);

        // --- Spec file (.ads) ---
        if (AdaHelper::isSplitPackages()) {
            $specFile = $root->addAdsFile($fileName);
            $specPkg = $specFile->at("types")->addPackageSpec($packageName);
            $specPrivate = $specPkg->at("private");
        } else {
            $specFile = CodeView::at("root-spec-file");
            $specPkg = CodeView::at("root-spec-public");
            $specPrivate = CodeView::at("root-spec-private");
        }

        CodeView::link($specFile, "spec-file");
        CodeView::link($specPkg, "spec-public");
        CodeView::link($specPrivate, "spec-private");

        // With/use clauses for used types
        AdaHelper::generateImports($this, $specFile->at("withs"));

        // Root types need Ada.Finalization for Limited_Controlled
        if (!$this->getSuperType()) {
            $specFile->at("withs")->addWith("Ada.Finalization", true);
        }

        // CDML description comment
        $specPkg->addEmptyLine();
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
        $specPkg->addGenericInstance("package", $mapPkg, "Ada.Containers.Indefinite_Ordered_Maps",
            ["Key_Type" => "String", "Element_Type" => $accessName]);

        // eType constant for non-abstract serializable types (used by Create)
        if ($this->isSerializable() && !$this->isAbstract()) {
            $specPkg->addEmptyLine();
            $eTypeConstName = Str::pascal($this->getName()) . "_E_Type";
            $ePackageConstName = Str::pascal($this->getPackage()->getName()) . "_E_Package";
            $specPkg->addVarDecl($eTypeConstName, "constant String", $ePackageConstName . ' & "/' . $this->getName() . '"');
        }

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
        if (AdaHelper::isSplitPackages()) {
            $bodyFile = $root->addAdbFile($fileName);
            $bodyPkg = $bodyFile->at("code")->addPackageBody($packageName);
        } else {
            $bodyFile = CodeView::at("root-body-file");
            $bodyPkg = CodeView::at("root-body");
        }
        CodeView::link($bodyFile, "body-file");
        CodeView::link($bodyPkg, "body");

        // Unchecked_Deallocation needed in body for Free
        $bodyFile->at("withs")->addWith("Ada.Unchecked_Deallocation");

        // --- Template file for user code ---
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

    private function generateCreateFunction(): void
    {
        $typeName = AdaHelper::getTypeName($this);
        $accessName = AdaHelper::getAccessName($this);
        $spec = CodeView::at("spec-public");
        $body = CodeView::at("body");

        // Init procedure (always generated, for both abstract and concrete)
        $initName = "Init_" . Str::pascal($this->getName());

        $spec->addCommentLine("Initializes an instance of " . $this->getName());
        $initDecl = $spec->addProcedure($initName);
        $initDecl->addParameter("Self", "in out {$typeName}'Class");
        if ($this->isSerializable()) {
            $initDecl->addParameter("E_Type", "String");
        }

        $body->addCommentLine("Initializes an instance of " . $this->getName());
        $initImpl = $body->addProcedure($initName, true);
        $initImpl->addParameter("Self", "in out {$typeName}'Class");
        if ($this->isSerializable()) {
            $initImpl->addParameter("E_Type", "String");
        }

        // Call parent Init if there's a supertype
        if ($this->getSuperType()) {
            if ($this->isSerializable()) {
                $parentInitName = "Init_" . Str::pascal($this->getParentClass()->getName());
                $initImpl->addSentence("Self.{$parentInitName} (E_Type)");
            } else {
                $parentInitName = "Init_" . Str::pascal($this->getParentClass()->getName());
                $initImpl->addSentence("Self.{$parentInitName}");
            }
        }

        // Initialization code placeholder
        $initCode = $initImpl->addTextBlock();
        $initCode->setConditionalHeader(true);
        $initHeader = $initCode->getHeader();
        $initHeader->addCommentLine("Initialization code");
        CodeView::link($initCode, "init-code");

        // Create function (only for non-abstract)
        if (!$this->isAbstract()) {
            $createName = "Create_" . Str::pascal($this->getName());
            $eTypeConstName = Str::pascal($this->getName()) . "_E_Type";

            $spec->addCommentLine("Creates a new instance of " . $this->getName());
            $spec->addFunction($createName)->setReturn($accessName);

            $body->addCommentLine("Creates a new instance of " . $this->getName());
            $func = $body->addFunction($createName, true);
            $func->setReturn($accessName);
            $func->at("decls")->addVarDecl("Result", $accessName, "new {$typeName}");
            if ($this->isSerializable()) {
                $func->addSentence("Result.{$initName} ({$eTypeConstName})");
            } else {
                $func->addSentence("Result.{$initName}");
            }
            $func->addSentence("return Result");

            // Free procedure (internal, in body) via Unchecked_Deallocation
            $body->addGenericInstance("procedure", "Free", "Ada.Unchecked_Deallocation",
                ["Object" => "{$typeName}'Class", "Name" => $accessName]);

            // Destroy procedure (public)
            $destroyName = "Destroy_" . Str::pascal($this->getName());
            $spec->addCommentLine("Destroys an instance of " . $this->getName());
            $destroyDecl = $spec->addProcedure($destroyName);
            $destroyDecl->addParameter("Object", "in out {$accessName}");

            $body->addCommentLine("Destroys an instance of " . $this->getName());
            $destroyImpl = $body->addProcedure($destroyName, true);
            $destroyImpl->addParameter("Object", "in out {$accessName}");
            $destroyImpl->addSentence("Free (Object)");
        }
    }

    private function generateInitializationCode(): void
    {
        $hasInits = !empty($this->getAttributeInits()) || !empty($this->getReferenceInits());

        // Check for inline reference initializations
        if (!$hasInits) {
            foreach ($this->getReferences() as $reference) {
                if (!is_null($reference->getInitValue())) {
                    $hasInits = true;
                    break;
                }
            }
        }

        if (!$hasInits) {
            return;
        }

        $initCode = CodeView::at("init-code");

        // Attribute initialization
        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->generateCode();
        }

        // Reference inline initialization
        foreach ($this->getReferences() as $reference) {
            if (!is_null($reference->getInitValue())) {
                $inlineValue = $reference->getInitValue()->getExpression();
                $inlineValue->generateCode($initCode, "Self", $reference);
            }
        }

        // Reference initialization
        foreach ($this->getReferenceInits() as $referenceInit) {
            $referenceInit->generateCode();
        }
    }

    private function generateFinalize(): void
    {
        $typeName = AdaHelper::getTypeName($this);

        // Spec declaration: overriding procedure Finalize
        $spec = CodeView::at("spec-public");
        $spec->addCommentLine("Releases internal references");
        $proc = $spec->addProcedure("Finalize");
        $proc->setOverriding(true);
        $proc->addParameter("Self", "in out {$typeName}");

        // Body implementation
        $body = CodeView::at("body");
        $body->addCommentLine("Releases internal references");
        $proc = $body->addProcedure("Finalize", true);
        $proc->setOverriding(true);
        $proc->addParameter("Self", "in out {$typeName}");

        // Release all references via their Unset methods
        $empty = true;
        foreach ($this->getReferences() as $reference) {
            if ($reference->isDerived() || $reference->isRefinement()) {
                continue;
            }
            $unsetMethod = AdaHelper::getMethodName("unset", $reference);
            $proc->addSentence("Self.{$unsetMethod}");
            $empty = false;
        }

        if ($empty) {
            $proc->addSentence("null");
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
