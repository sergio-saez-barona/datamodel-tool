<?php

namespace ItiCps\Idmt\Code\Php\JSON;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class PhpJSONCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Php\JSON\PhpJSONAttribute::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Php\JSON\PhpJSONBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Php\JSON\PhpJSONClassType::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Php\JSON\PhpJSONEnumType::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Php\JSON\PhpJSONPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Php\JSON\PhpJSONParameter::class,
        ModelObject::ERecordType => \ItiCps\Idmt\Code\Php\JSON\PhpJSONRecordType::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Php\JSON\PhpJSONReference::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Php\JSON\PhpJSONSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
