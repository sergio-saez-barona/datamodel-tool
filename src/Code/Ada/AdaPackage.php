<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\ClassifierKind;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Support\Facades\Log;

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

        // Each class type and datatype gets its own child package
        foreach ($this->getTypes() as $type) {
            /** @var CodeEntityInterface $type */
            $type->generateCode();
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
        CodeView::link($specPkg, "root-spec");

        // These places are used by enums and basic types
        CodeView::link($specPkg, "root-spec");
        CodeView::link($specPkg->at("private"), "root-spec-private");
    }
}
