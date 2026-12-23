<?php

/**
 * @file Rules.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Ssaezba\DataModel\Input;

class Rules
{
    const CDML_SPEC = 'CdmlSpec';
    const IMPORT_SPEC = 'ImportSpec';
    const EXTENSION_SPEC = 'ExtensionSpec';
    const PACKAGE_SPEC = 'PackageSpec';
    const PACKAGE_DEF = 'PackageDef';
    const PACKAGE_NS = 'PackageNs';
    const PACKAGE_FLAGS = 'PackageFlags';
    const PACKAGE_OPTIONS = 'PackageOptions';
    const PACKAGE_ELEMENT = 'PackageElement';
    const PACKAGE_TYPE_ELEMENT = 'PackageTypeElement';
    const CLASS_TYPE_SPEC = 'ClassTypeSpec';
    const CLASS_TYPE_DEF = 'ClassTypeDef';
    const CLASS_DETAILS = 'ClassDetails';
    const CLASS_EXTENSION = 'ClassExtension';
    const INTERFACE_IMPLEMENTATION = 'InterfaceImplementation';
    const NORMAL_CLASS_FLAGS = 'NormalClassFlags';
    const ANY_CLASS_FLAGS = 'AnyClassFlags';
    const NORMAL_CLASS_OPTIONS = 'NormalClassOptions';
    const TRANSIENT_CLASS_OPTIONS = 'TransientClassOptions';
    const CLASS_TYPE_ELEMENT = 'ClassTypeElement';
    const CLASS_TYPE_MEMBER_DECL = 'ClassTypeMemberDecl';
    const CLASS_TYPE_MEMBER_INIT = 'ClassTypeMemberInit';
    const STRUCTURAL_ELEMENT_OPTIONS = 'StructuralElementOptions';
    const ATTRIBUTE_SPEC = 'AttributeSpec';
    const ATTRIBUTE_DEF = 'AttributeDef';
    const ATTRIBUTE_ELEMENT = 'AttributeElement';
    const ATTRIBUTE_OPTIONS = 'AttributeOptions';
    const ATTRIBUTE_FLAGS = 'AttributeFlags';
    const ALIAS_SPEC = 'AliasSpec';
    const REFERENCE_SPEC = 'ReferenceSpec';
    const REFERENCE_DEF = 'ReferenceDef';
    const REFERENCE_ELEMENT = 'ReferenceElement';
    const RELATION_KIND = 'RelationKind';
    const REFERENCE_TARGET = 'ReferenceTarget';
    const REFERENCE_OPTIONS = 'ReferenceOptions';
    const REFERENCE_FLAGS = 'ReferenceFlags';
    const REFERENCE_RESOLUTION_KIND = 'ReferenceResolutionKind';
    const REFINEMENT_SPEC = 'RefinementSpec';
    const OPERATION_SPEC = 'OperationSpec';
    const OPERATION_DEF = 'OperationDef';
    const OPERATION_ELEMENT = 'OperationElement';
    const PARAMETER_LIST = 'ParameterList';
    const PARAMETER_SPEC = 'ParameterSpec';
    const DIRECTION_KIND = 'DirectionKind';
    const DATA_KIND = 'DataKind';
    const RETURNED_TYPE = 'ReturnedType';
    const OPERATION_FLAGS = 'OperationFlags';
    const EXTENSION_OPTIONS = 'ExtensionOptions';
    const INTERFACE_SPEC = 'InterfaceSpec';
    const INTERFACE_DEF = 'InterfaceDef';
    const INTERFACE_EXTENSION = 'InterfaceExtension';
    const INTERFACE_FLAGS = 'InterfaceFlags';
    const INTERFACE_ELEMENT = 'InterfaceElement';
    const INTERFACE_OPERATION_SPEC = 'InterfaceOperationSpec';
    const INTERFACE_OPERATION_DEF = 'InterfaceOperationDef';
    const RECORD_TYPE_SPEC = 'RecordTypeSpec';
    const RECORD_TYPE_DEF = 'RecordTypeDef';
    const RECORD_TYPE_ELEMENT = 'RecordTypeElement';
    const RECORD_TYPE_MEMBER_DECL = 'RecordTypeMemberDecl';
    const RECORD_TYPE_MEMBER_INIT = 'RecordTypeMemberInit';
    const BASIC_TYPE_SPEC = 'BasicTypeSpec';
    const BASIC_TYPE_DEF = 'BasicTypeDef';
    const BASIC_TYPE_ELEMENT = 'BasicTypeElement';
    const NATIVE_REPRESENTATION_SPEC = 'NativeRepresentationSpec';
    const NATIVE_REPRESENTATION_DEF = 'NativeRepresentationDef';
    const NATIVE_REPRESENTATION_DEFAULT_VALUE = 'NativeRepresentationDefaultValue';
    const NATIVE_REPRESENTATION_FLAGS = 'NativeRepresentationFlags';
    const NATIVE_REPRESENTATION_DEPENDENCIES = 'NativeRepresentationDependencies';
    const ENUM_TYPE_SPEC = 'EnumTypeSpec';
    const ENUM_DEF = 'EnumDef';
    const ENUM_ELEMENT_LIST = 'EnumElementList';
    const ENUM_LITERAL_SPEC = 'EnumLiteralSpec';
    const ENUM_LITERAL_ELEMENT = 'EnumLiteralElement';
    const INDEX_VALUE = 'IndexValue';
    const ATTRIBUTE_INIT = 'AttributeInit';
    const ATTRIBUTE_INLINE_VALUE = 'AttributeInlineValue';
    const ATTRIBUTE_EXPRESSION = 'AttributeExpression';
    const ATTRIBUTE_INLINE_EXPRESSION = 'AttributeInlineExpression';
    const LITERAL_VALUE = 'LiteralValue';
    const IDENTIFIER_LITERAL_VALUE = 'IdentifierLiteralValue';
    const INTEGER_LITERAL_VALUE = 'IntegerLiteralValue';
    const DECIMAL_LITERAL_VALUE = 'DecimalLiteralValue';
    const STRING_LITERAL_VALUE = 'StringLiteralValue';
    const TYPE_EXPRESSION_VALUE = 'TypeExpressionValue';
    const RECORD_VALUE = 'RecordValue';
    const ATTRIBUTE_LIST_VALUE = 'AttributeListValue';
    const REFERENCE_INIT = 'ReferenceInit';
    const REFERENCE_INLINE_VALUE = 'ReferenceInlineValue';
    const REFERENCE_EXPRESSION = 'ReferenceExpression';
    const INLINE_REFERENCE_EXPRESSION = 'InlineReferenceExpression';
    const CLASS_VALUE = 'ClassValue';
    const OBJECT_VALUE = 'ObjectValue';
    const OBJECT_INIT = 'ObjectInit';
    const REFERENCE_LIST_VALUE = 'ReferenceListValue';
    const PARAMETER_INLINE_VALUE = 'ParameterInlineValue';
    const ANNOTATIONS_LIST = 'AnnotationsList';
    const ANNOTATION_SPEC = 'AnnotationSpec';
    const DETAIL_SPEC = 'DetailSpec';
    const CARDINALITY_SPEC = 'CardinalitySpec';
    const SINGLE_SPEC = 'SingleSpec';
    const IS_REQUIRED = 'IsRequired';
    const MULTIPLE_SPEC = 'MultipleSpec';
    const ARRAY_SPEC = 'ArraySpec';
    const RANGE_SPEC = 'RangeSpec';
    const MAP_SPEC = 'MapSpec';
    const ELEMENT_TYPE = 'ElementType';
    const TYPE_REFERENCE = 'TypeReference';
    const ELEMENT_REFERENCE = 'ElementReference';
    const VISIBILITY_KIND = 'VisibilityKind';
    const IS_ABSTRACT = 'IsAbstract';
    const IS_FINAL = 'IsFinal';
    const IS_TRANSIENT = 'IsTransient';
    const IS_SINGLETON = 'IsSingleton';
    const IS_DERIVED = 'IsDerived';
    const IS_REFINEMENT = 'IsRefinement';
    const IS_ALIAS = 'IsAlias';
    const IS_STATIC = 'IsStatic';
    const IS_VIRTUAL = 'IsVirtual';
    const PERMISSION_SPEC = 'PermissionSpec';


}

