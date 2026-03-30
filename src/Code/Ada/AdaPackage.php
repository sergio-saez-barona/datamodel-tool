<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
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

        $this->generatePackageFiles();

        // Generate code for each type
        foreach ($this->getTypes() as $type) {
            /** @var CodeEntityInterface $type */
            $type->generateCode();
        }
    }

    private function generatePackageFiles(): void
    {
        $packageName = AdaHelper::getPackageName($this);
        $fileName = AdaHelper::getFileName($packageName);
        $root = CodeView::at("root");

        // --- Spec file (.ads) ---
        $specFile = $root->addAdsFile($fileName);
        CodeView::link($specFile, "spec-file");

        // Package spec
        $specPkg = $specFile->at("types")->addPackageSpec($packageName);
        CodeView::link($specPkg, "spec");
        CodeView::link($specPkg, "spec-public");

        // Private section
        CodeView::link($specPkg->at("private"), "spec-private");

        // --- Body file (.adb) ---
        $bodyFile = $root->addAdbFile($fileName);
        CodeView::link($bodyFile, "body-file");

        // Package body
        $bodyPkg = $bodyFile->at("code")->addPackageBody($packageName);
        CodeView::link($bodyPkg, "body");
    }
}
