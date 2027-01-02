<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php\RDF;

use Ssaezba\DataModel\Input\ModelFactory;
use Ssaezba\DataModel\Input\ModelObject;

class PhpRDFCodeFactory
{
    private static array $classes = [
        // Refined objects
        ModelObject::EAttribute => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFAttribute::class,
        ModelObject::EBasicType => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFBasicType::class,
        ModelObject::EClassType => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFClassType::class,
        ModelObject::EEnumType => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFEnumType::class,
        ModelObject::EPackage => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFPackage::class,
        ModelObject::EParameter => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFParameter::class,
        ModelObject::ERecordType => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFRecordType::class,
        ModelObject::EReference => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFReference::class,
        ModelObject::ESpecification => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFSpecification::class
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
