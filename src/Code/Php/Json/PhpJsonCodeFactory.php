<?php

namespace ItiCps\Idmt\Code\Php\Json;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class PhpJsonCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Php\Json\PhpJsonAttribute::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Php\Json\PhpJsonBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Php\Json\PhpJsonClassType::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Php\Json\PhpJsonEnumType::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Php\Json\PhpJsonPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Php\Json\PhpJsonParameter::class,
        ModelObject::ERecordType => \ItiCps\Idmt\Code\Php\Json\PhpJsonRecordType::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Php\Json\PhpJsonReference::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Php\Json\PhpJsonSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
