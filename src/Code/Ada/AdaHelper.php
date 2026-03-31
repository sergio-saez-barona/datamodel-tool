<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EEnumLiteral;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Utilities\Str;

class AdaHelper
{
    public static function getTypeName(EClassType $classType): string
    {
        return $classType->getName() . "_Type";
    }

    public static function getAccessName(EClassType $classType): string
    {
        return $classType->getName() . "_Access";
    }

    public static function getRecordName(EDataType $dataType): string
    {
        return $dataType->getName();
    }

    public static function getEnumName(EEnumType $enumType): string
    {
        return $enumType->getName();
    }

    public static function getEnumIdentifier(EEnumLiteral $literal): string
    {
        return Str::pascal($literal->getName());
    }

    public static function getMethodName(string $operation, EStructuralElement $eStructuralElement): string
    {
        $prefix = match ($operation) {
            "get", "set", "unset" => self::getPrefix($eStructuralElement, $operation),
            "add" => self::getPrefix($eStructuralElement, $operation, "addTo"),
            "find" => self::getPrefix($eStructuralElement, $operation, "findIn"),
            "remove" => self::getPrefix($eStructuralElement, $operation,"removeFrom"),
            default => $operation
        };

        return Str::pascal($prefix . ucfirst($eStructuralElement->getName()));
    }

    public static function getPrefix(EStructuralElement $eStructuralElement, string $operation, string $default = ""): string
    {
        $default = $default ?: $operation;
        return ($value = $eStructuralElement->findAnnotationValue("eData", $operation)) ? $value : $default;
    }

    public static function getPackageName(EPackage $package): string
    {
        $path = $package->getParents();
        $path[] = $package->getName();

        return implode(".", $path);
    }

    public static function getMemberName(EStructuralElement $member): string
    {
        return Str::pascal($member->getName());
    }

    public static function getFileName(string $packageName): string
    {
        return strtolower(str_replace(".", "-", $packageName));
    }

    /**
     * Returns the Ada package name for a vector instantiation.
     * e.g. "Boolean_Vectors" for a vector of Boolean
     */
    public static function getVectorPackageName(string $elementType): string
    {
        return Str::pascal($elementType) . "_Vectors";
    }

    /**
     * Returns the Ada package name for a map instantiation.
     * e.g. "Foo_Maps" for a map of Foo
     */
    public static function getMapPackageName(string $elementType): string
    {
        return Str::pascal($elementType) . "_Maps";
    }

    /**
     * Generates with/use clauses for a classifier's used types.
     */
    public static function generateImports(
        \ItiCps\Idmt\Model\EClassifier $classifier,
        \ItiCps\Code\Core\Node $withs
    ): void
    {
        $ownPackageName = self::getPackageName($classifier->getPackage());
        $needsVectors = false;
        $needsMaps = false;
        $addedWiths = [];

        foreach ($classifier->getUsedTypes() as $typeRef) {
            $usedClassifier = $typeRef->getClassifier();
            $kind = $usedClassifier->getKind();

            // Basic types: add required packages (e.g. Interfaces)
            if ($kind == \ItiCps\Idmt\Model\ClassifierKind::BasicType) {
                $native = $usedClassifier->findInRepresentations("ada");
                if ($native) {
                    foreach ($native->getRequiredUrls() as $url) {
                        if (!isset($addedWiths[$url])) {
                            $withs->addWith($url, true);
                            $addedWiths[$url] = true;
                        }
                    }
                }
                continue;
            }

            // Enums from own package: no with needed (in root package)
            if ($kind == \ItiCps\Idmt\Model\ClassifierKind::EnumType) {
                $enumPackage = self::getPackageName($usedClassifier->getPackage());
                if ($enumPackage === $ownPackageName) {
                    // Same package root, just need with of root package
                    if (!isset($addedWiths[$enumPackage])) {
                        $withs->addWith($enumPackage, true);
                        $addedWiths[$enumPackage] = true;
                    }
                    continue;
                }
            }

            // ClassType or DataType: with their child package
            $usedPackageName = self::getPackageName($usedClassifier->getPackage());
            $childPackage = $usedPackageName . "." . $usedClassifier->getName();

            if (!isset($addedWiths[$childPackage])) {
                $withs->addWith($childPackage, true);
                $addedWiths[$childPackage] = true;
            }
        }

        // Check if we need container packages
        foreach ($classifier->getUsedTypes() as $typeRef) {
            $usedClassifier = $typeRef->getClassifier();
            // Check all members that use this type for array/map cardinality
            // For now, always add containers if there are any non-single cardinalities
        }

        // Add Ada.Containers if needed (we'll refine this later)
        $withs->addWith("Ada.Containers.Vectors");
        $withs->addWith("Ada.Containers.Ordered_Maps");
        $withs->addWith("Ada.Strings.Unbounded", true);
    }
}
