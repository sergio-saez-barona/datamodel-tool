<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Idmt\Model\Visibility;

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

    public static function getTraitName(EClassType $eClassType): string
    {
        return self::getClassName($eClassType) . "Operations";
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