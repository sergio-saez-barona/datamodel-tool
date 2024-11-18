<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EEnumLiteral;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Idmt\Model\Visibility;
use ItiCps\Utilities\Str;

class PhpHelper
{
    public static function getClassName(EClassType $classType): string
    {
        return $classType->getName();
    }

    public static function getDataTypeName(EDataType $dataType): string
    {
        return $dataType->getName();
    }

    public static function getEnumName(EEnumType $enumType): string
    {
        return $enumType->getName();
    }

    public static function getEnumIdentifier(EEnumLiteral $literal): string
    {
        return Str::studly($literal->getName());
    }

    public static function getMethodName(string $operation, EStructuralElement $eStructuralElement): string
    {
        $prefix = match ($operation) {
          "get" => self::getPrefix("get", $eStructuralElement),
          "set" => "set",
          "unset" => "unset",
          "add" => "addTo",
          "find" => "findIn",
          "remove" => "removeFrom",
        };

        return $prefix . ucfirst($eStructuralElement->getName());
    }

    public static function getPrefix(string $operation, EStructuralElement $eStructuralElement): string
    {
        return ($value = $eStructuralElement->findAnnotationValue("eData", $operation)) ? $value : $operation;
    }

    public static function getTraitName(EClassType|EDataType $type): string
    {
        return self::getClassName($type) . "Operations";
    }

    public static function getVisibility(EStructuralElement $eStructuralElement): string
    {
        return match ($eStructuralElement->getVisibility()) {
            Visibility::Public => 'public',
            Visibility::Protected => 'protected',
            Visibility::Private => 'private',
            Visibility::Internal => "",
        };
    }

    public static function getNamespace(EPackage $package): string
    {
        $path = $package->getParents();
        $path[] = $package->getName();

        return implode("\\", $path);
    }

    public static function getMemberName(EStructuralElement $member): string
    {
        return "_" . lcfirst($member->getName());
    }

}