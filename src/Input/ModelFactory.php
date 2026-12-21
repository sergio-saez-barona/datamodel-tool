<?php

/**
 * @file ModelFactory.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Ssaezba\DataModel\Input;

class ModelFactory extends \Ssaezba\ParserSupport\ModelFactoryBase
{

    private array $classes = [
        ModelObject::ESpecification => \Ssaezba\DataModel\Model\ESpecification::class,
        ModelObject::ImportSpec => \Ssaezba\DataModel\Model\ImportSpec::class,
        ModelObject::ExtensionSpec => \Ssaezba\DataModel\Model\ExtensionSpec::class,
        ModelObject::EPackage => \Ssaezba\DataModel\Model\EPackage::class,
        ModelObject::EClassType => \Ssaezba\DataModel\Model\EClassType::class,
        ModelObject::EStructuralElement => \Ssaezba\DataModel\Model\EStructuralElement::class,
        ModelObject::EAttribute => \Ssaezba\DataModel\Model\EAttribute::class,
        ModelObject::EReference => \Ssaezba\DataModel\Model\EReference::class,
        ModelObject::EOperation => \Ssaezba\DataModel\Model\EOperation::class,
        ModelObject::EParameter => \Ssaezba\DataModel\Model\EParameter::class,
        ModelObject::EInterfaceType => \Ssaezba\DataModel\Model\EInterfaceType::class,
        ModelObject::ERecordType => \Ssaezba\DataModel\Model\ERecordType::class,
        ModelObject::EBasicType => \Ssaezba\DataModel\Model\EBasicType::class,
        ModelObject::ENativeRepresentation => \Ssaezba\DataModel\Model\ENativeRepresentation::class,
        ModelObject::EEnumType => \Ssaezba\DataModel\Model\EEnumType::class,
        ModelObject::EEnumLiteral => \Ssaezba\DataModel\Model\EEnumLiteral::class,
        ModelObject::EAttributeInit => \Ssaezba\DataModel\Model\EAttributeInit::class,
        ModelObject::EAttributeValue => \Ssaezba\DataModel\Model\EAttributeValue::class,
        ModelObject::ELiteralValue => \Ssaezba\DataModel\Model\ELiteralValue::class,
        ModelObject::ETypeExpressionValue => \Ssaezba\DataModel\Model\ETypeExpressionValue::class,
        ModelObject::ERecordValue => \Ssaezba\DataModel\Model\ERecordValue::class,
        ModelObject::EAttributeListValue => \Ssaezba\DataModel\Model\EAttributeListValue::class,
        ModelObject::EReferenceInit => \Ssaezba\DataModel\Model\EReferenceInit::class,
        ModelObject::EReferenceValue => \Ssaezba\DataModel\Model\EReferenceValue::class,
        ModelObject::EClassValue => \Ssaezba\DataModel\Model\EClassValue::class,
        ModelObject::EObjectValue => \Ssaezba\DataModel\Model\EObjectValue::class,
        ModelObject::EReferenceListValue => \Ssaezba\DataModel\Model\EReferenceListValue::class,
        ModelObject::EParameterValue => \Ssaezba\DataModel\Model\EParameterValue::class,
        ModelObject::EModelElement => \Ssaezba\DataModel\Model\EModelElement::class,
        ModelObject::EAnnotation => \Ssaezba\DataModel\Model\EAnnotation::class,
        ModelObject::EDetail => \Ssaezba\DataModel\Model\EDetail::class,
        ModelObject::SingleCardinality => \Ssaezba\DataModel\Model\SingleCardinality::class,
        ModelObject::ArrayCardinality => \Ssaezba\DataModel\Model\ArrayCardinality::class,
        ModelObject::MapCardinality => \Ssaezba\DataModel\Model\MapCardinality::class,
        ModelObject::ETypedElement => \Ssaezba\DataModel\Model\ETypedElement::class,
        ModelObject::ETypeReference => \Ssaezba\DataModel\Model\ETypeReference::class,
        ModelObject::EElementReference => \Ssaezba\DataModel\Model\EElementReference::class,
    ];

    public function __construct()
    {
        parent::__construct($this->classes);
    }

}

