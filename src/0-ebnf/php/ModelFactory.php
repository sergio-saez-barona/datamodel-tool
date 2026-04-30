<?php

/**
 * @file ModelFactory.php
 * 
 * @author Sergio Sáez <ssaez@iti.es>
 * @author Cyber-Physical Systems Group
 * @author Instituto Tecnológico de Informática
 */

namespace ItiCps\Idmt\Input;

class ModelFactory extends \ItiCps\Input\Parser\ModelFactoryBase
{

    private array $classes = [
        ModelObject::ESpecification => \ItiCps\Idmt\Model\ESpecification::class,
        ModelObject::ImportSpec => \ItiCps\Idmt\Model\ImportSpec::class,
        ModelObject::ExtensionSpec => \ItiCps\Idmt\Model\ExtensionSpec::class,
        ModelObject::EPackage => \ItiCps\Idmt\Model\EPackage::class,
        ModelObject::EClassType => \ItiCps\Idmt\Model\EClassType::class,
        ModelObject::EStructuralElement => \ItiCps\Idmt\Model\EStructuralElement::class,
        ModelObject::EAttribute => \ItiCps\Idmt\Model\EAttribute::class,
        ModelObject::EReference => \ItiCps\Idmt\Model\EReference::class,
        ModelObject::EOperation => \ItiCps\Idmt\Model\EOperation::class,
        ModelObject::EParameter => \ItiCps\Idmt\Model\EParameter::class,
        ModelObject::EInterfaceType => \ItiCps\Idmt\Model\EInterfaceType::class,
        ModelObject::EDataType => \ItiCps\Idmt\Model\EDataType::class,
        ModelObject::EBasicType => \ItiCps\Idmt\Model\EBasicType::class,
        ModelObject::ENativeRepresentation => \ItiCps\Idmt\Model\ENativeRepresentation::class,
        ModelObject::EEnumType => \ItiCps\Idmt\Model\EEnumType::class,
        ModelObject::EEnumLiteral => \ItiCps\Idmt\Model\EEnumLiteral::class,
        ModelObject::EAttributeInit => \ItiCps\Idmt\Model\EAttributeInit::class,
        ModelObject::EAttributeValue => \ItiCps\Idmt\Model\EAttributeValue::class,
        ModelObject::ELiteralValue => \ItiCps\Idmt\Model\ELiteralValue::class,
        ModelObject::ETypeExpressionValue => \ItiCps\Idmt\Model\ETypeExpressionValue::class,
        ModelObject::EDataTypeValue => \ItiCps\Idmt\Model\EDataTypeValue::class,
        ModelObject::EAttributeListValue => \ItiCps\Idmt\Model\EAttributeListValue::class,
        ModelObject::EReferenceInit => \ItiCps\Idmt\Model\EReferenceInit::class,
        ModelObject::EReferenceValue => \ItiCps\Idmt\Model\EReferenceValue::class,
        ModelObject::EClassValue => \ItiCps\Idmt\Model\EClassValue::class,
        ModelObject::EObjectValue => \ItiCps\Idmt\Model\EObjectValue::class,
        ModelObject::EReferenceListValue => \ItiCps\Idmt\Model\EReferenceListValue::class,
        ModelObject::EParameterValue => \ItiCps\Idmt\Model\EParameterValue::class,
        ModelObject::EModelElement => \ItiCps\Idmt\Model\EModelElement::class,
        ModelObject::EAnnotation => \ItiCps\Idmt\Model\EAnnotation::class,
        ModelObject::EDetail => \ItiCps\Idmt\Model\EDetail::class,
        ModelObject::SingleCardinality => \ItiCps\Idmt\Model\SingleCardinality::class,
        ModelObject::ArrayCardinality => \ItiCps\Idmt\Model\ArrayCardinality::class,
        ModelObject::MapCardinality => \ItiCps\Idmt\Model\MapCardinality::class,
        ModelObject::ETypedElement => \ItiCps\Idmt\Model\ETypedElement::class,
        ModelObject::ETypeReference => \ItiCps\Idmt\Model\ETypeReference::class,
        ModelObject::EElementReference => \ItiCps\Idmt\Model\EElementReference::class,
    ];

    public function __construct()
    {
        parent::__construct($this->classes);
    }

}

