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

    private function generateRootPackage(): void
    {
        $packageName = AdaHelper::getPackageName($this);
        $fileName = AdaHelper::getFileName($packageName);
        $root = CodeView::at("root");

        // --- Spec file (.ads) ---
        $specFile = $root->addAdsFile($fileName);
        CodeView::link($specFile, "root-spec-file");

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

        // Package body (always needed for enum conversion functions)
        $bodyFile = $root->addAdbFile($fileName);
        CodeView::link($bodyFile, "root-body-file");

        $bodyPkg = $bodyFile->at("code")->addPackageBody($packageName);
        CodeView::link($bodyPkg, "root-body");
    }
}
