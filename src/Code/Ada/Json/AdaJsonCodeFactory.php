<?php

namespace ItiCps\Idmt\Code\Ada\Json;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class AdaJsonCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Ada\Json\AdaJsonAttribute::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Ada\Json\AdaJsonBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Ada\Json\AdaJsonClassType::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Ada\Json\AdaJsonEnumType::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Ada\Json\AdaJsonPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Ada\Json\AdaJsonParameter::class,
        ModelObject::ERecordType => \ItiCps\Idmt\Code\Ada\Json\AdaJsonRecordType::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Ada\Json\AdaJsonReference::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Ada\Json\AdaJsonSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
