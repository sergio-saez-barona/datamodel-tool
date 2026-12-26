<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\DataModel\Input\ModelFactory;
use Ssaezba\DataModel\Input\ModelObject;

class PhpCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \Ssaezba\DataModel\Code\Php\PhpAttribute::class,
        ModelObject::EAttributeInit => \Ssaezba\DataModel\Code\Php\PhpAttributeInit::class,
        ModelObject::EAttributeListValue => \Ssaezba\DataModel\Code\Php\PhpAttributeListValue::class,
        ModelObject::EAttributeValue => \Ssaezba\DataModel\Code\Php\PhpAttributeValue::class,
        ModelObject::EBasicType => \Ssaezba\DataModel\Code\Php\PhpBasicType::class,
        ModelObject::EClassType => \Ssaezba\DataModel\Code\Php\PhpClassType::class,
        ModelObject::EClassValue => \Ssaezba\DataModel\Code\Php\PhpClassValue::class,
        ModelObject::EEnumType => \Ssaezba\DataModel\Code\Php\PhpEnumType::class,
        ModelObject::EInterfaceType => \Ssaezba\DataModel\Code\Php\PhpInterfaceType::class,
        ModelObject::ELiteralValue => \Ssaezba\DataModel\Code\Php\PhpLiteralValue::class,
        ModelObject::EObjectValue => \Ssaezba\DataModel\Code\Php\PhpObjectValue::class,
        ModelObject::EOperation => \Ssaezba\DataModel\Code\Php\PhpOperation::class,
        ModelObject::EPackage => \Ssaezba\DataModel\Code\Php\PhpPackage::class,
        ModelObject::EParameter => \Ssaezba\DataModel\Code\Php\PhpParameter::class,
        ModelObject::EParameterValue => \Ssaezba\DataModel\Code\Php\PhpParameterValue::class,
        ModelObject::ERecordType => \Ssaezba\DataModel\Code\Php\PhpRecordType::class,
        ModelObject::ERecordValue => \Ssaezba\DataModel\Code\Php\PhpRecordValue::class,
        ModelObject::EReference => \Ssaezba\DataModel\Code\Php\PhpReference::class,
        ModelObject::EReferenceInit => \Ssaezba\DataModel\Code\Php\PhpReferenceInit::class,
        ModelObject::EReferenceListValue => \Ssaezba\DataModel\Code\Php\PhpReferenceListValue::class,
        ModelObject::EReferenceValue => \Ssaezba\DataModel\Code\Php\PhpReferenceValue::class,
        ModelObject::ESpecification => \Ssaezba\DataModel\Code\Php\PhpSpecification::class,
        ModelObject::ETypeExpressionValue => \Ssaezba\DataModel\Code\Php\PhpTypeExpressionValue::class,
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
