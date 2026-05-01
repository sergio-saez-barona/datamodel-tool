<?php

namespace ItiCps\Idmt\Code\Cpp\JSON;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class CppJSONCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONAttribute::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONClassType::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONEnumType::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONParameter::class,
        ModelObject::ERecordType => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONRecordType::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONReference::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
