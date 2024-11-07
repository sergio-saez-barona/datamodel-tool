<?php

namespace ItiCps\Idmt\Providers;

use ItiCps\Idmt\Model\ESpecification;
use ItiCps\Idmt\Model\ExternalReference;
use ItiCps\Idmt\Model\ImportSpec;
use ItiCps\Idmt\Model\MemberType;
use ItiCps\Idmt\Model\ReferenceType;
use ItiCps\Idmt\Model\ValueType;
use ItiCps\Idmt\Contracts\DependenciesInterface;
use ItiCps\Idmt\Support\Facades\Model;
use ItiCps\Support\Facades\Config;

class DependencyManager implements DependenciesInterface
{
    /** @var ImportSpec[] $usedImports */
    private array $usedImports = [];
    private array $coreImports = [];

    public function __construct()
    {
        $coreTypes = Config::load("core-types");
        $this->coreValues = $coreTypes["values"];
        $this->coreImports = $coreTypes["imports"];
    }

    public function addUsedImport(ImportSpec $import)
    {
        if (!isset($this->usedImports[$import->getPackageName()])) {
            $this->usedImports[$import->getPackageName()] = $import;
        }
    }

    public function addUsedType(MemberType $type): void
    {
        if ($type instanceof ValueType) {
            $value = $type->getType();
            $packageName = explode("::", $this->coreValues[$value]['etype'])[0];
            if (!isset($this->usedImports[$packageName])) {
                $import = ImportSpec::create();
                $import->setPackageName($packageName);
                $import->setFilename($this->coreImports[$packageName]);
                $this->usedImports[$packageName] = $import;
            }
        } elseif ($type instanceof ReferenceType) {
            $this->addExternalType($type->getType());
        }
    }

    public function clearUsedImports(): void
    {
        $this->usedImports = [];
    }

    /**
     * @return array
     */
    public function getUsedImports(): array
    {
        return $this->usedImports;
    }

    /**
     * @param ExternalReference $externalReference
     * @return void
     */
    public function addExternalType(ExternalReference $externalReference): void
    {
        /** @var ESpecification $spec */
        $spec = Model::getSpec();

        $packageName = $externalReference->getPackageName();
        $import = $spec->findInImports($packageName);
        if (!isset($this->usedImports[$packageName])) {
            $this->usedImports[$packageName] = $import;
        }
    }

}