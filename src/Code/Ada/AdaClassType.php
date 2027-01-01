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
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Support\Std;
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
        $this->generateTypeCode();
        $this->generateCreateFunction();
        $this->generateInitializationCode();
        $this->generateFinalize();
        if ($this->isSingleton()) {
            $this->generateGetInstance();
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

    /**
     * A singleton is a normal class with a function that returns its only instance (created on demand)
     */
    private function generateGetInstance(): void
    {
        $accessName = AdaHelper::getAccessName($this);
        $createName = "Create_" . Str::pascal($this->getName());
        $spec = CodeView::at("spec-public");
        $body = CodeView::at("body");
        $spec->addCommentLine("Returns the only instance of " . $this->getName());
        $spec->addFunction("Get_Instance")->setReturn($accessName);
        $body->addVarDecl("Instance", $accessName, "null");
        $body->addCommentLine("Returns the only instance of " . $this->getName());
        $func = $body->addFunction("Get_Instance", true);
        $func->setReturn($accessName);
        $ifCode = $func->addIf("Instance = null");
        $ifCode->addSentence("Instance := {$createName}");
        $func->addSentence("return Instance");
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

        // Body file (.adb) places are needed by the with clauses of the body
        if (AdaHelper::isSplitPackages()) {
            $bodyFileForWiths = $root->addAdbFile($fileName);
            $bodyPkgForWiths = $bodyFileForWiths->at("code")->addPackageBody($packageName);
        } else {
            $bodyFileForWiths = CodeView::at("root-body-file");
            $bodyPkgForWiths = CodeView::at("root-body");
        }
        // With/use clauses for used types
        AdaHelper::generateImports($this, $specFile->at("withs"), true, $bodyFileForWiths->at("withs"));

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
            ["Index_Type" => AdaHelper::getIndexTypeName(), "Element_Type" => $accessName]);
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
        $bodyFile = $bodyFileForWiths;
        $bodyPkg = $bodyPkgForWiths;
        CodeView::link($bodyFile, "body-file");
        CodeView::link($bodyPkg, "body");

        // Unchecked_Deallocation needed in body for Free
        $bodyFile->at("withs")->addWith("Ada.Unchecked_Deallocation");
        $bodyFile->at("withs")->addWith("ECore.Statistics");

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
        $withEType = $this->hasETypeParameter();
        $initDecl = $spec->addProcedure($initName);
        $initDecl->addParameter("Self", "in out {$typeName}'Class");
        if ($withEType) {
            $initDecl->addParameter("E_Type", "String");
        }
        $body->addCommentLine("Initializes an instance of " . $this->getName());
        $initImpl = $body->addProcedure($initName, true);
        $initImpl->addParameter("Self", "in out {$typeName}'Class");
        if ($withEType) {
            $initImpl->addParameter("E_Type", "String");
        }
        // Call parent Init if there's a supertype
        if ($this->getSuperType()) {
            $parentInitName = "Init_" . Str::pascal($this->getParentClass()->getName());
            $initImpl->addSentence("Self.{$parentInitName}" . ($withEType ? " (E_Type)" : ""));
        }
        // The root of the serializable classes stores the eType and generates the identifier
        if ($this->getFullName() == Std::EClass) {
            $setType = Str::pascal("set" . ucfirst(Std::EType));
            $setId = Str::pascal("set" . ucfirst(Std::EId));
            $initImpl->addSentence("Self.{$setType} (E_Type)");
            $initImpl->addSentence("Self.{$setId} (ECore.Statistics.New_Identifier)");
        }
        if (!$this->getSuperType()) {
            // An empty body is not valid Ada
            $initImpl->addSentence("null");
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
            $func->at("decls")->addVarDecl("Result", "constant {$accessName}", "new {$typeName}");
            if ($this->hasETypeParameter()) {
                $func->addSentence("Result.{$initName} ({$eTypeConstName})");
            } else {
                $func->addSentence("Result.{$initName}");
            }
            $func->addSentence("return Result");

        }
        // Free: deallocates the object; the Finalize of the class frees the contained objects (recursively)
        $freeName = "Free_Instance";
        $body->addGenericInstance("procedure", $freeName, "Ada.Unchecked_Deallocation",
            ["Object" => "{$typeName}'Class", "Name" => $accessName]);
        $spec->addCommentLine("Frees an instance of " . $this->getName() . " and the objects it contains");
        $freeDecl = $spec->addProcedure("Free");
        $freeDecl->addParameter("Object", "in out {$accessName}");
        $body->addCommentLine("Frees an instance of " . $this->getName() . " and the objects it contains");
        $freeImpl = $body->addProcedure("Free", true);
        $freeImpl->addParameter("Object", "in out {$accessName}");
        $ifCode = $freeImpl->addIf("Object /= null");
        $ifCode->addSentence("{$freeName} (Object)");
        $ifCode->addSentence("ECore.Statistics.Count_Deallocation");
    }

    /**
     * Condition (sprintf pattern, %s is the contained object) under which a contained object is freed by this
     * class: it has no eContainer, or this object is its eContainer. Null if the contained objects have no
     * eContainer (they are not EClass objects): they are always freed
     */
    private function getOwnedCondition(AdaReference $reference): ?string
    {
        $type = $reference->getTypeClass();
        if (!($type->isSerializable() || $type->getFullName() == Std::EClass)) {
            return null;
        }
        $getter = AdaHelper::getMethodName("get", $type->findReference(Std::EContainer));
        $condition = "%1\$s.{$getter} = null";
        if ($this->isSerializable() || $this->getFullName() == Std::EClass) {
            $condition .= " or else %1\$s.{$getter} = ECore.EClass.EClass_Access'(Self'Unchecked_Access)";
        }
        return $condition;
    }

    /**
     * The Init procedure of a serializable class receives the eType and passes it to its parent class.
     * The root of the serializable classes (EClass) stores it
     */
    private function hasETypeParameter(): bool
    {
        return $this->isSerializable() || $this->getFullName() == Std::EClass;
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

        // Containment: free the contained objects. Other references are not owned: they are only forgotten.
        // An object can be in several containments (e.g. in its parent and in the contents of an EResource):
        // it is freed only by its eContainer (or, if it has none, by the containment that has it). All the
        // objects are checked before any of them is freed
        $empty = true;
        foreach ($this->getReferences() as $reference) {
            if ($reference->isDerived() || $reference->isRefinement()) {
                continue;
            }
            $empty = false;
            /** @var AdaReference $reference */
            $field = "Self." . AdaHelper::getFieldName($reference);
            $kind = $reference->getCardinality()->getKind();
            $freeProc = AdaHelper::getUnitName($reference->getTypeClass()) . ".Free";
            $access = AdaHelper::getQualifiedAccessName($reference->getTypeClass());
            if (!$reference->isOwning()) {
                $proc->addSentence(($kind == CardinalityKind::Single) ? "{$field} := null" : "{$field}.Clear");
                continue;
            }
            $owned = $this->getOwnedCondition($reference);
            if ($kind == CardinalityKind::Single) {
                $proc->addText("declare");
                $proc->addTab();
                $proc->addText("Child : {$access} := {$access} ({$field});");
                if ($owned) {
                    $proc->addText("use type ECore.EClass.EClass_Access;");
                }
                $proc->addUntab();
                $proc->addText("begin");
                $proc->addTab();
                $proc->addText("{$field} := null;");
                $proc->addText("if Child /= null" . ($owned ? " and then (" . sprintf($owned, "Child") . ")" : "") . " then");
                $proc->addTab();
                $proc->addText("{$freeProc} (Child);");
                $proc->addUntab();
                $proc->addText("end if;");
                $proc->addUntab();
                $proc->addText("end;");
                continue;
            }
            $map = ($kind == CardinalityKind::Map);
            $container = ($map ? $reference->getMapPackage() . ".Map" : $reference->getVectorPackage() . ".Vector");
            $proc->addText("declare");
            $proc->addTab();
            $proc->addText("Owned : {$container};");
            if ($owned) {
                $proc->addText("use type ECore.EClass.EClass_Access;");
            }
            $proc->addUntab();
            $proc->addText("begin");
            $proc->addTab();
            if ($map) {
                $mapPackage = $reference->getMapPackage();
                $proc->addText("for Position in {$field}.Iterate loop");
                $proc->addTab();
                if ($owned) {
                    $proc->addText("if " . sprintf($owned, "{$mapPackage}.Element (Position)") . " then");
                    $proc->addTab();
                }
                $proc->addText("Owned.Insert ({$mapPackage}.Key (Position), {$mapPackage}.Element (Position));");
                if ($owned) {
                    $proc->addUntab();
                    $proc->addText("end if;");
                }
                $proc->addUntab();
                $proc->addText("end loop;");
            } else {
                $proc->addText("for Element of {$field} loop");
                $proc->addTab();
                if ($owned) {
                    $proc->addText("if " . sprintf($owned, "Element") . " then");
                    $proc->addTab();
                }
                $proc->addText("Owned.Append (Element);");
                if ($owned) {
                    $proc->addUntab();
                    $proc->addText("end if;");
                }
                $proc->addUntab();
                $proc->addText("end loop;");
            }
            $proc->addText("{$field}.Clear;");
            $proc->addText("for Element of Owned loop");
            $proc->addTab();
            $proc->addText("declare");
            $proc->addTab();
            $proc->addText("Child : {$access} := {$access} (Element);");
            $proc->addUntab();
            $proc->addText("begin");
            $proc->addTab();
            $proc->addText("{$freeProc} (Child);");
            $proc->addUntab();
            $proc->addText("end;");
            $proc->addUntab();
            $proc->addText("end loop;");
            $proc->addUntab();
            $proc->addText("end;");
        }
        // Parent class
        if ($this->getSuperType()) {
            $parentUnit = AdaHelper::getUnitName($this->getParentClass());
            $parentType = AdaHelper::getTypeName($this->getParentClass());
            $proc->addSentence("{$parentUnit}.Finalize ({$parentUnit}.{$parentType} (Self))");
            $empty = false;
        }
        if ($empty) {
            $proc->addSentence("null");
        }
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        // Qualified with the unit: the unit can be only limited with'ed
        $unit = AdaHelper::getUnitName($this);
        if ($cardinality instanceof SingleCardinality) {
            return AdaHelper::getQualifiedAccessName($this);
        }
        if ($cardinality instanceof MapCardinality) {
            return $unit . "." . AdaHelper::getMapPackageName($this->getName()) . ".Map";
        }
        return $unit . "." . AdaHelper::getVectorPackageName($this->getName()) . ".Vector";
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }
        return "null";
    }
}
