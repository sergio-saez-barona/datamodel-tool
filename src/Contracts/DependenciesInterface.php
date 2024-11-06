<?php

namespace ItiCps\Idmt\Contracts;

use ItiCps\Idmt\Model\MemberType;

interface DependenciesInterface
{
    public function addUsedType(MemberType $type): void;
    public function getUsedImports(): array;
    public function clearUsedImports(): void;
}