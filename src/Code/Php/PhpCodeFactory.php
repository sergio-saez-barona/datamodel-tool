<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class PhpCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Php\PhpAttribute::class,
        ModelObject::EAttributeInit => \ItiCps\Idmt\Code\Php\PhpAttributeInit::class,
        ModelObject::EAttributeListValue => \ItiCps\Idmt\Code\Php\PhpAttributeListValue::class,
        ModelObject::EAttributeValue => \ItiCps\Idmt\Code\Php\PhpAttributeValue::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Php\PhpBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Php\PhpClassType::class,
        ModelObject::EClassValue => \ItiCps\Idmt\Code\Php\PhpClassValue::class,
        ModelObject::EDataType => \ItiCps\Idmt\Code\Php\PhpDataType::class,
        ModelObject::EDataTypeValue => \ItiCps\Idmt\Code\Php\PhpDataTypeValue::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Php\PhpEnumType::class,
        ModelObject::EInterfaceType => \ItiCps\Idmt\Code\Php\PhpInterfaceType::class,
        ModelObject::ELiteralValue => \ItiCps\Idmt\Code\Php\PhpLiteralValue::class,
        ModelObject::EObjectValue => \ItiCps\Idmt\Code\Php\PhpObjectValue::class,
        ModelObject::EOperation => \ItiCps\Idmt\Code\Php\PhpOperation::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Php\PhpPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Php\PhpParameter::class,
        ModelObject::EParameterValue => \ItiCps\Idmt\Code\Php\PhpParameterValue::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Php\PhpReference::class,
        ModelObject::EReferenceInit => \ItiCps\Idmt\Code\Php\PhpReferenceInit::class,
        ModelObject::EReferenceListValue => \ItiCps\Idmt\Code\Php\PhpReferenceListValue::class,
        ModelObject::EReferenceValue => \ItiCps\Idmt\Code\Php\PhpReferenceValue::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Php\PhpSpecification::class,
        ModelObject::ETypeExpressionValue => \ItiCps\Idmt\Code\Php\PhpTypeExpressionValue::class,
        ModelObject::ETypeReference => \ItiCps\Idmt\Code\Php\PhpTypeReference::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
