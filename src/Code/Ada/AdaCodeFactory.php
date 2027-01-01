<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Input\ModelFactory;
use Ssaezba\DataModel\Input\ModelObject;

class AdaCodeFactory
{
    private static array $classes = [
        ModelObject::EAttribute => \Ssaezba\DataModel\Code\Ada\AdaAttribute::class,
        ModelObject::EAttributeInit => \Ssaezba\DataModel\Code\Ada\AdaAttributeInit::class,
        ModelObject::EAttributeListValue => \Ssaezba\DataModel\Code\Ada\AdaAttributeListValue::class,
        ModelObject::EAttributeValue => \Ssaezba\DataModel\Code\Ada\AdaAttributeValue::class,
        ModelObject::EBasicType => \Ssaezba\DataModel\Code\Ada\AdaBasicType::class,
        ModelObject::EClassType => \Ssaezba\DataModel\Code\Ada\AdaClassType::class,
        ModelObject::EClassValue => \Ssaezba\DataModel\Code\Ada\AdaClassValue::class,
        ModelObject::ERecordType => \Ssaezba\DataModel\Code\Ada\AdaRecordType::class,
        ModelObject::ERecordValue => \Ssaezba\DataModel\Code\Ada\AdaRecordValue::class,
        ModelObject::EEnumType => \Ssaezba\DataModel\Code\Ada\AdaEnumType::class,
        ModelObject::EInterfaceType => \Ssaezba\DataModel\Code\Ada\AdaInterfaceType::class,
        ModelObject::ELiteralValue => \Ssaezba\DataModel\Code\Ada\AdaLiteralValue::class,
        ModelObject::EObjectValue => \Ssaezba\DataModel\Code\Ada\AdaObjectValue::class,
        ModelObject::EOperation => \Ssaezba\DataModel\Code\Ada\AdaOperation::class,
        ModelObject::EPackage => \Ssaezba\DataModel\Code\Ada\AdaPackage::class,
        ModelObject::EParameter => \Ssaezba\DataModel\Code\Ada\AdaParameter::class,
        ModelObject::EParameterValue => \Ssaezba\DataModel\Code\Ada\AdaParameterValue::class,
        ModelObject::EReference => \Ssaezba\DataModel\Code\Ada\AdaReference::class,
        ModelObject::EReferenceInit => \Ssaezba\DataModel\Code\Ada\AdaReferenceInit::class,
        ModelObject::EReferenceListValue => \Ssaezba\DataModel\Code\Ada\AdaReferenceListValue::class,
        ModelObject::EReferenceValue => \Ssaezba\DataModel\Code\Ada\AdaReferenceValue::class,
        ModelObject::ESpecification => \Ssaezba\DataModel\Code\Ada\AdaSpecification::class,
        ModelObject::ETypeExpressionValue => \Ssaezba\DataModel\Code\Ada\AdaTypeExpressionValue::class,
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
