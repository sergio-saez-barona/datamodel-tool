<?php

namespace ItiCps\Idmt\Code\Cpp\Json;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class CppJsonCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Cpp\Json\CppJsonAttribute::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Cpp\Json\CppJsonBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Cpp\Json\CppJsonClassType::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Cpp\Json\CppJsonEnumType::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Cpp\Json\CppJsonPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Cpp\Json\CppJsonParameter::class,
        ModelObject::ERecordType => \ItiCps\Idmt\Code\Cpp\Json\CppJsonRecordType::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Cpp\Json\CppJsonReference::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Cpp\Json\CppJsonSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
