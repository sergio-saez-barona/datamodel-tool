<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada\JSON;

use Ssaezba\DataModel\Input\ModelFactory;
use Ssaezba\DataModel\Input\ModelObject;

class AdaJSONCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONAttribute::class,
        ModelObject::EBasicType => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONBasicType::class,
        ModelObject::EClassType => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONClassType::class,
        ModelObject::EEnumType => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONEnumType::class,
        ModelObject::EPackage => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONPackage::class,
        ModelObject::EParameter => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONParameter::class,
        ModelObject::ERecordType => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONRecordType::class,
        ModelObject::EReference => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONReference::class,
        ModelObject::ESpecification => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
