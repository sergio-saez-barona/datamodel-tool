<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Support\Facades\Log;

class PhpPackage extends EPackage implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating code for package '{$this->getFullName()}' ...");

        // Process Types
        foreach ($this->getTypes() as $type) {
            $type->generateCode();
        }
    }

}
