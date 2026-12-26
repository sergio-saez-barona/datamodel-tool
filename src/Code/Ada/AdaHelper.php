<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EEnumLiteral;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\AppSupport\Utilities\Str;
use Ssaezba\PhpFastCode\Core\TextBlock;

class AdaHelper
{
    private static bool $splitPackages = true;

    public static function setSplitPackages(bool $split): void
    {
        self::$splitPackages = $split;
    }

    public static function isSplitPackages(): bool
    {
        return self::$splitPackages;
    }

    public static function getTypeName(EClassType $classType): string
    {
        return Str::pascal($classType->getName()) . "_Type";
    }

    public static function getAccessName(EClassType $classType): string
    {
        return Str::pascal($classType->getName()) . "_Access";
    }

    public static function getRecordName(ERecordType $record): string
    {
        return Str::pascal($record->getName());
    }

    public static function getEnumName(EEnumType $enumType): string
    {
        return Str::pascal($enumType->getName());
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
            "remove" => self::getPrefix($eStructuralElement, $operation, "removeFrom"),
            "delete" => self::getPrefix($eStructuralElement, $operation, "deleteFrom"),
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

        return implode(".", array_map([Str::class, 'pascal'], $path));
    }

    public static function getMemberName(EStructuralElement $member): string
    {
        return Str::pascal($member->getName());
    }

    /**
     * Returns the parameter name for access methods with suffix to avoid keyword conflicts.
     * Attributes: Name_Value, References: Name_Reference
     */
    public static function getParamName(EStructuralElement $member): string
    {
        $baseName = Str::pascal($member->getName());

        if ($member instanceof \Ssaezba\DataModel\Model\EReference) {
            return $baseName . "_Reference";
        }

        return $baseName . "_Value";
    }

    /**
     * Returns the record field name with suffix to avoid Ada keyword conflicts.
     * Attributes: Name_Field, Name_Field_Array, Name_Field_Map
     * References: Name_Ref, Name_Ref_Array, Name_Ref_Map
     */
    public static function getFieldName(EStructuralElement $member): string
    {
        $baseName = Str::pascal($member->getName());

        if ($member instanceof \Ssaezba\DataModel\Model\EReference) {
            $suffix = "_Ref";
        } else {
            $suffix = "_Field";
        }

        $cardinality = $member->getCardinality();
        if ($cardinality instanceof \Ssaezba\DataModel\Model\ArrayCardinality) {
            $suffix .= "_Array";
        } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            $suffix .= "_Map";
        }

        return $baseName . $suffix;
    }

    public static function getOperationName(\Ssaezba\DataModel\Model\EOperation $operation): string
    {
        return Str::pascal($operation->getName());
    }

    public static function getParameterName(\Ssaezba\DataModel\Model\EParameter $parameter): string
    {
        return Str::pascal($parameter->getName());
    }

    public static function getFileName(string $packageName): string
    {
        return strtolower(str_replace(".", "-", $packageName));
    }

    /**
     * Returns true if the native Ada type needs String<->Unbounded_String conversion
     * in getters/setters
     */
    public static function needsStringConversion(\Ssaezba\DataModel\Model\EClassifier $classifier): bool
    {
        if ($classifier->getKind() != \Ssaezba\DataModel\Model\ClassifierKind::BasicType) {
            return false;
        }
        $native = $classifier->findInRepresentations("ada");
        return $native && $native->getNativeType() === "Unbounded_String";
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
        EClassifier $classifier,
        TextBlock   $withs,
        bool        $needContainers = true
    ): void
    {
        $ownPackageName = self::getPackageName($classifier->getPackage());
        $addedWiths = [];

        foreach ($classifier->getUsedTypes() as $typeRef) {
            $usedClassifier = $typeRef->getClassifier();
            $kind = $usedClassifier->getKind();

            // Basic types: add required packages (e.g. Interfaces)
            if ($kind == \Ssaezba\DataModel\Model\ClassifierKind::BasicType) {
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
            if ($kind == \Ssaezba\DataModel\Model\ClassifierKind::EnumType) {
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

            // ClassType or RecordType: with their child package (or root package if not split)
            $usedPackageName = self::getPackageName($usedClassifier->getPackage());
            $usedPackage = (self::isSplitPackages()) ?
                $usedPackageName . "." . Str::pascal($usedClassifier->getName()) : $usedPackageName;

            // Don't import ourselves
            $selfPackage = (self::isSplitPackages()) ?
                $ownPackageName . "." . Str::pascal($classifier->getName()) : $ownPackageName;

            if (!isset($addedWiths[$usedPackage]) && $usedPackage !== $selfPackage) {
                $withs->addWith($usedPackage, true);
                $addedWiths[$usedPackage] = true;
            }
        }

        // Add Ada.Containers if needed (we'll refine this later)
        if ($needContainers) {
            $withs->addWith("Ada.Containers.Vectors");
            $withs->addWith("Ada.Containers.Indefinite_Ordered_Maps");
            $withs->addWith("Ada.Strings.Unbounded", true);
        }
    }
}
