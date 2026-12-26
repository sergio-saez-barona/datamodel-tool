<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Input\ModelFactory;
use Ssaezba\DataModel\Input\ModelObject;

class CppCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \Ssaezba\DataModel\Code\Cpp\CppAttribute::class,
        ModelObject::EAttributeInit => \Ssaezba\DataModel\Code\Cpp\CppAttributeInit::class,
        ModelObject::EAttributeListValue => \Ssaezba\DataModel\Code\Cpp\CppAttributeListValue::class,
        ModelObject::EAttributeValue => \Ssaezba\DataModel\Code\Cpp\CppAttributeValue::class,
        ModelObject::EBasicType => \Ssaezba\DataModel\Code\Cpp\CppBasicType::class,
        ModelObject::EClassType => \Ssaezba\DataModel\Code\Cpp\CppClassType::class,
        ModelObject::EClassValue => \Ssaezba\DataModel\Code\Cpp\CppClassValue::class,
        ModelObject::EEnumType => \Ssaezba\DataModel\Code\Cpp\CppEnumType::class,
        ModelObject::EInterfaceType => \Ssaezba\DataModel\Code\Cpp\CppInterfaceType::class,
        ModelObject::ELiteralValue => \Ssaezba\DataModel\Code\Cpp\CppLiteralValue::class,
        ModelObject::EObjectValue => \Ssaezba\DataModel\Code\Cpp\CppObjectValue::class,
        ModelObject::EOperation => \Ssaezba\DataModel\Code\Cpp\CppOperation::class,
        ModelObject::EPackage => \Ssaezba\DataModel\Code\Cpp\CppPackage::class,
        ModelObject::EParameter => \Ssaezba\DataModel\Code\Cpp\CppParameter::class,
        ModelObject::EParameterValue => \Ssaezba\DataModel\Code\Cpp\CppParameterValue::class,
        ModelObject::ERecordType => \Ssaezba\DataModel\Code\Cpp\CppRecordType::class,
        ModelObject::ERecordValue => \Ssaezba\DataModel\Code\Cpp\CppRecordValue::class,
        ModelObject::EReference => \Ssaezba\DataModel\Code\Cpp\CppReference::class,
        ModelObject::EReferenceInit => \Ssaezba\DataModel\Code\Cpp\CppReferenceInit::class,
        ModelObject::EReferenceListValue => \Ssaezba\DataModel\Code\Cpp\CppReferenceListValue::class,
        ModelObject::EReferenceValue => \Ssaezba\DataModel\Code\Cpp\CppReferenceValue::class,
        ModelObject::ESpecification => \Ssaezba\DataModel\Code\Cpp\CppSpecification::class,
        ModelObject::ETypeExpressionValue => \Ssaezba\DataModel\Code\Cpp\CppTypeExpressionValue::class,
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
