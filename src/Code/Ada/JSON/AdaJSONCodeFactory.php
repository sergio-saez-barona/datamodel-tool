<?php

namespace ItiCps\Idmt\Code\Ada\JSON;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class AdaJSONCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONAttribute::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONClassType::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONEnumType::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONParameter::class,
        ModelObject::ERecordType => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONRecordType::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONReference::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
