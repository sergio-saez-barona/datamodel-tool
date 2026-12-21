<?php

/**
 * @file ModelObject.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Ssaezba\DataModel\Input;

class ModelObject
{

    const ESpecification = 'ESpecification';
    const ImportSpec = 'ImportSpec';
    const ExtensionSpec = 'ExtensionSpec';
    const EPackage = 'EPackage';
    const EClassType = 'EClassType';
    const EStructuralElement = 'EStructuralElement';
    const EAttribute = 'EAttribute';
    const EReference = 'EReference';
    const EOperation = 'EOperation';
    const EParameter = 'EParameter';
    const EInterfaceType = 'EInterfaceType';
    const ERecordType = 'ERecordType';
    const EBasicType = 'EBasicType';
    const ENativeRepresentation = 'ENativeRepresentation';
    const EEnumType = 'EEnumType';
    const EEnumLiteral = 'EEnumLiteral';
    const EAttributeInit = 'EAttributeInit';
    const EAttributeValue = 'EAttributeValue';
    const ELiteralValue = 'ELiteralValue';
    const ETypeExpressionValue = 'ETypeExpressionValue';
    const ERecordValue = 'ERecordValue';
    const EAttributeListValue = 'EAttributeListValue';
    const EReferenceInit = 'EReferenceInit';
    const EReferenceValue = 'EReferenceValue';
    const EClassValue = 'EClassValue';
    const EObjectValue = 'EObjectValue';
    const EReferenceListValue = 'EReferenceListValue';
    const EParameterValue = 'EParameterValue';
    const EModelElement = 'EModelElement';
    const EAnnotation = 'EAnnotation';
    const EDetail = 'EDetail';
    const SingleCardinality = 'SingleCardinality';
    const ArrayCardinality = 'ArrayCardinality';
    const MapCardinality = 'MapCardinality';
    const ETypedElement = 'ETypedElement';
    const ETypeReference = 'ETypeReference';
    const EElementReference = 'EElementReference';
}

