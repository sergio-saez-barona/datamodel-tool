<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class CppCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Cpp\CppAttribute::class,
        ModelObject::EAttributeInit => \ItiCps\Idmt\Code\Cpp\CppAttributeInit::class,
        ModelObject::EAttributeListValue => \ItiCps\Idmt\Code\Cpp\CppAttributeListValue::class,
        ModelObject::EAttributeValue => \ItiCps\Idmt\Code\Cpp\CppAttributeValue::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Cpp\CppBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Cpp\CppClassType::class,
        ModelObject::EClassValue => \ItiCps\Idmt\Code\Cpp\CppClassValue::class,
        ModelObject::EDataType => \ItiCps\Idmt\Code\Cpp\CppDataType::class,
        ModelObject::EDataTypeValue => \ItiCps\Idmt\Code\Cpp\CppDataTypeValue::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Cpp\CppEnumType::class,
        ModelObject::EInterfaceType => \ItiCps\Idmt\Code\Cpp\CppInterfaceType::class,
        ModelObject::ELiteralValue => \ItiCps\Idmt\Code\Cpp\CppLiteralValue::class,
        ModelObject::EObjectValue => \ItiCps\Idmt\Code\Cpp\CppObjectValue::class,
        ModelObject::EOperation => \ItiCps\Idmt\Code\Cpp\CppOperation::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Cpp\CppPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Cpp\CppParameter::class,
        ModelObject::EParameterValue => \ItiCps\Idmt\Code\Cpp\CppParameterValue::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Cpp\CppReference::class,
        ModelObject::EReferenceInit => \ItiCps\Idmt\Code\Cpp\CppReferenceInit::class,
        ModelObject::EReferenceListValue => \ItiCps\Idmt\Code\Cpp\CppReferenceListValue::class,
        ModelObject::EReferenceValue => \ItiCps\Idmt\Code\Cpp\CppReferenceValue::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Cpp\CppSpecification::class,
        ModelObject::ETypeExpressionValue => \ItiCps\Idmt\Code\Cpp\CppTypeExpressionValue::class,
        ModelObject::ETypeReference => \ItiCps\Idmt\Code\Cpp\CppTypeReference::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
