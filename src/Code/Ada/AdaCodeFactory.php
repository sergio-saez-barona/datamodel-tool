<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class AdaCodeFactory
{
    private static array $classes = [
        ModelObject::EAttribute => \ItiCps\Idmt\Code\Ada\AdaAttribute::class,
        ModelObject::EAttributeInit => \ItiCps\Idmt\Code\Ada\AdaAttributeInit::class,
        ModelObject::EAttributeListValue => \ItiCps\Idmt\Code\Ada\AdaAttributeListValue::class,
        ModelObject::EAttributeValue => \ItiCps\Idmt\Code\Ada\AdaAttributeValue::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Code\Ada\AdaBasicType::class,
        ModelObject::EClassType => \ItiCps\Idmt\Code\Ada\AdaClassType::class,
        ModelObject::EClassValue => \ItiCps\Idmt\Code\Ada\AdaClassValue::class,
        ModelObject::EDataType => \ItiCps\Idmt\Code\Ada\AdaDataType::class,
        ModelObject::EDataTypeValue => \ItiCps\Idmt\Code\Ada\AdaDataTypeValue::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Code\Ada\AdaEnumType::class,
        ModelObject::EInterfaceType => \ItiCps\Idmt\Code\Ada\AdaInterfaceType::class,
        ModelObject::ELiteralValue => \ItiCps\Idmt\Code\Ada\AdaLiteralValue::class,
        ModelObject::EObjectValue => \ItiCps\Idmt\Code\Ada\AdaObjectValue::class,
        ModelObject::EOperation => \ItiCps\Idmt\Code\Ada\AdaOperation::class,
        ModelObject::EPackage => \ItiCps\Idmt\Code\Ada\AdaPackage::class,
        ModelObject::EParameter => \ItiCps\Idmt\Code\Ada\AdaParameter::class,
        ModelObject::EParameterValue => \ItiCps\Idmt\Code\Ada\AdaParameterValue::class,
        ModelObject::EReference => \ItiCps\Idmt\Code\Ada\AdaReference::class,
        ModelObject::EReferenceInit => \ItiCps\Idmt\Code\Ada\AdaReferenceInit::class,
        ModelObject::EReferenceListValue => \ItiCps\Idmt\Code\Ada\AdaReferenceListValue::class,
        ModelObject::EReferenceValue => \ItiCps\Idmt\Code\Ada\AdaReferenceValue::class,
        ModelObject::ESpecification => \ItiCps\Idmt\Code\Ada\AdaSpecification::class,
        ModelObject::ETypeExpressionValue => \ItiCps\Idmt\Code\Ada\AdaTypeExpressionValue::class,
        ModelObject::ETypeReference => \ItiCps\Idmt\Code\Ada\AdaTypeReference::class,
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
