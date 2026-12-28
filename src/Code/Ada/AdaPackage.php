<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\PhpFastCode\Ada\AdaWith;
use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\ClassifierKind;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\AppSupport\Utilities\Str;

class AdaPackage extends EPackage implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating Ada code for package '{$this->getFullName()}' ...");

        AdaHelper::setCurrentPackage($this->getFullName());
        // Root package for enums and basic types
        $this->generateRootPackage();

        // Each class type and record gets its own child package
        foreach ($this->getTypes() as $type) {
            /** @var CodeEntityInterface $type */
            $type->generateCode();
        }

        // Removes duplicated imports
        if (!AdaHelper::isSplitPackages()) {
            /** @var TextBlock $specWiths */
            $specWiths = CodeView::at("root-spec-file.withs");
            $this->optimizeImports($specWiths);

            /** @var TextBlock $bodyWiths */
            $bodyWiths = CodeView::at("root-body-file.withs");
            $this->optimizeImports($bodyWiths);
        }
    }

    private function optimizeImports(TextBlock $withs): void {
        if ($withs->hasContents()) {
            $imports = $withs->getContents();
            $optimized = [];
            foreach ($imports as $import) {
                /** @var AdaWith $import */
                $previous = $optimized[$import->getPackageName()] ?? false;
                $optimized[$import->getPackageName()] = $previous || $import->isUseClause();
            }
            ksort($optimized);

            $withs->setContents([]);
            foreach ($optimized as $packageName => $useClause) {
                $withs->addWith($packageName, $useClause);
            }
        }
    }

    /**
     * The package has enumerations or basic types, instantiated with the containers in the root package
     */
    private function hasContainerInstances(): bool
    {
        foreach ($this->getTypes() as $type) {
            $kind = $type->getKind();
            if ($kind == ClassifierKind::EnumType
                || ($kind == ClassifierKind::BasicType && $this->getName() == AdaHelper::getCorePackageName())) {
                return true;
            }
        }
        return false;
    }

    private function hasEnumerations(): bool
    {
        foreach ($this->getTypes() as $type) {
            if ($type->getKind() == ClassifierKind::EnumType) {
                return true;
            }
        }
        return false;
    }

    /**
     * Parent packages of the package (Demo for Demo.Shop): empty specs, so the child units can be compiled
     */
    private function generateParentPackages(): void
    {
        $root = CodeView::at("root");
        $path = [];
        foreach ($this->getParents() as $parent) {
            $path[] = Str::pascal($parent);
            $name = implode(".", $path);
            $file = $root->addAdsFile(AdaHelper::getFileName($name));
            $package = $file->at("types")->addPackageSpec($name);
            $package->addCommentLine("Parent package of " . AdaHelper::getPackageName($this));
        }
    }

    private function generateRootPackage(): void
    {
        $packageName = AdaHelper::getPackageName($this);
        $fileName = AdaHelper::getFileName($packageName);
        $root = CodeView::at("root");
        $this->generateParentPackages();
        // --- Spec file (.ads) ---
        $specFile = $root->addAdsFile($fileName);
        CodeView::link($specFile, "root-spec-file");
        if ($this->hasContainerInstances()) {
            $specFile->at("withs")->addWith("Ada.Containers.Vectors");
            $specFile->at("withs")->addWith("Ada.Containers.Indefinite_Ordered_Maps");
        }
        // Package spec
        $specPkg = $specFile->at("types")->addPackageSpec($packageName);
        // These places are used by enums and basic types
        CodeView::link($specPkg, "root-spec-public");
        CodeView::link($specPkg->at("private"), "root-spec-private");
        // E_Package constant for serializable type identification
        if (!$this->isTransient()) {
            $constName = Str::pascal($this->getName()) . "_E_Package";
            $specPkg->addVarDecl($constName, "constant String", '"' . $this->getFullName() . '"');
            $specPkg->addEmptyLine();
        }
        if ($this->getName() == AdaHelper::getCorePackageName()) {
            // Index of the vectors of every package
            $specPkg->addCommentLine("Index of the vectors");
            $specPkg->addTypeDecl("Collection_Index", "range 0 .. Natural'Last - 1");
            $specPkg->addEmptyLine();
        } elseif ($this->hasContainerInstances()) {
            $specFile->at("withs")->addWith(AdaHelper::getCorePackageName());
        }
        // Package body (needed by the enumeration conversion functions and when the packages are not split)
        // A package spec that needs no body must not have one
        if (!AdaHelper::isSplitPackages() || $this->hasEnumerations()) {
            $bodyFile = $root->addAdbFile($fileName);
            CodeView::link($bodyFile, "root-body-file");
            $bodyPkg = $bodyFile->at("code")->addPackageBody($packageName);
            CodeView::link($bodyPkg, "root-body");
        }
    }
}
