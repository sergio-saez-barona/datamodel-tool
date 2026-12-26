<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp\JSON;

use Ssaezba\DataModel\Input\ModelFactory;
use Ssaezba\DataModel\Input\ModelObject;

class CppJSONCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONAttribute::class,
        ModelObject::EBasicType => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONBasicType::class,
        ModelObject::EClassType => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONClassType::class,
        ModelObject::EEnumType => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONEnumType::class,
        ModelObject::EPackage => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONPackage::class,
        ModelObject::EParameter => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONParameter::class,
        ModelObject::ERecordType => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONRecordType::class,
        ModelObject::EReference => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONReference::class,
        ModelObject::ESpecification => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
