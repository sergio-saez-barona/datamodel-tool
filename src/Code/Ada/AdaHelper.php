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
}
