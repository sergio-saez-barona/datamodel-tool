<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php\JSON;

use Ssaezba\DataModel\Input\ModelFactory;
use Ssaezba\DataModel\Input\ModelObject;

class PhpJSONCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONAttribute::class,
        ModelObject::EBasicType => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONBasicType::class,
        ModelObject::EClassType => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONClassType::class,
        ModelObject::EEnumType => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONEnumType::class,
        ModelObject::EPackage => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONPackage::class,
        ModelObject::EParameter => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONParameter::class,
        ModelObject::ERecordType => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONRecordType::class,
        ModelObject::EReference => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONReference::class,
        ModelObject::ESpecification => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
