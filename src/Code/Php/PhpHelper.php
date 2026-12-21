<?php

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EEnumLiteral;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\Visibility;
use Ssaezba\AppSupport\Utilities\Str;

class PhpHelper
{
    public static function getClassName(EClassType $classType): string
    {
        return $classType->getName();
    }

    public static function getRecordTypeName(ERecordType $record): string
    {
        return $record->getName();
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
            "get", "set", "unset" => self::getPrefix($eStructuralElement, $operation),
            "add" => self::getPrefix($eStructuralElement, $operation, "addTo"),
            "find" => self::getPrefix($eStructuralElement, $operation, "findIn"),
            "remove" => self::getPrefix($eStructuralElement, $operation,"removeFrom"),
            "delete" => self::getPrefix($eStructuralElement, $operation,"deleteFrom"),
            default => $operation
        };

        return $prefix . ucfirst($eStructuralElement->getName());
    }

    public static function getPrefix(EStructuralElement $eStructuralElement, string $operation, string $default = ""): string
    {
        $default = $default ?: $operation;
        return ($value = $eStructuralElement->findAnnotationValue("eData", $operation)) ? $value : $default;
    }

    public static function getTraitName(EClassType|ERecordType $type): string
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