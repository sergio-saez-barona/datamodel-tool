<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EEnumLiteral;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\Visibility;
use Ssaezba\AppSupport\Utilities\Str;

class PhpHelper
{
    public static function getClassName(EClassType $classType): string
    {
        return $classType->getName();
    }

    public static function getRecordTypeName(ERecordType $record): string
    {
        return $record->getName();
    }

    public static function getEnumName(EEnumType $enumType): string
    {
        return $enumType->getName();
    }

    public static function getEnumIdentifier(EEnumLiteral $literal): string
    {
        return Str::studly($literal->getName());
    }

    public static function getMethodName(string $operation, EStructuralElement $eStructuralElement): string
    {
        $prefix = match ($operation) {
            "get", "set", "unset" => self::getPrefix($eStructuralElement, $operation),
            "add" => self::getPrefix($eStructuralElement, $operation, "addTo"),
            "find" => self::getPrefix($eStructuralElement, $operation, "findIn"),
            "remove" => self::getPrefix($eStructuralElement, $operation,"removeFrom"),
            "delete" => self::getPrefix($eStructuralElement, $operation,"deleteFrom"),
            default => $operation
        };

        return $prefix . ucfirst($eStructuralElement->getName());
    }

    public static function getPrefix(EStructuralElement $eStructuralElement, string $operation, string $default = ""): string
    {
        $default = $default ?: $operation;
        return ($value = $eStructuralElement->findAnnotationValue("eData", $operation)) ? $value : $default;
    }

    public static function getTraitName(EClassType|ERecordType $type): string
    {
        return self::getClassName($type) . "Operations";
    }

    public static function getVisibility(EStructuralElement $eStructuralElement): string
    {
        return match ($eStructuralElement->getVisibility()) {
            Visibility::Public => 'public',
            Visibility::Protected => 'protected',
            Visibility::Private => 'private',
            Visibility::Internal => "",
        };
    }

    /**
     * Logical name of the package with the root types of the model (core-types.cdml of ssaezba/datamodel-core)
     */
    public const CorePackage = "ECore";

    /**
     * PHP namespace of the runtime library (ssaezba/datamodel-core) implementing the root types
     */
    public const CoreNamespace = "Ssaezba\\DataModelCore";
    /**
     * PHP namespace of the runtime library of the RDF serialization (ssaezba/datamodel-rdf)
     */
    public const RdfNamespace = "Ssaezba\\DataModelRdf";

    private static bool $finalAccessors = true;

    /**
     * If false, the access methods (get, set, add, ...) are not final, so the subclasses
     * of the model classes can override them
     */
    public static function setFinalAccessors(bool $finalAccessors): void
    {
        self::$finalAccessors = $finalAccessors;
    }

    public static function isFinalAccessors(): bool
    {
        return self::$finalAccessors;
    }

    public static function getNamespace(EPackage $package): string
    {
        $path = $package->getParents();
        $path[] = $package->getName();
        $namespace = implode("\\", $path);

        return $namespace === self::CorePackage ? self::CoreNamespace : $namespace;
    }

    public static function getMemberName(EStructuralElement $member): string
    {
        return "_" . lcfirst($member->getName());
    }


    /**
     * Member with the identifiers (eId or URI) of the objects of a reference with a resolution kind
     */
    public static function getRefMemberName(EReference $reference): string
    {
        return self::getMemberName($reference) . (self::isSingle($reference) ? "Ref" : "Refs");
    }
    /**
     * Member that tells if the objects of a remote collection are loaded
     */
    public static function getResolvedMemberName(EReference $reference): string
    {
        return self::getMemberName($reference) . "Resolved";
    }
    /**
     * Access methods to the identifiers of a reference with a resolution kind:
     * getXRef / getXRefs, setXRef, addToXRef
     */
    public static function getRefMethodName(string $operation, EReference $reference): string
    {
        return match ($operation) {
            "get" => "get" . ucfirst($reference->getName()) . (self::isSingle($reference) ? "Ref" : "Refs"),
            "set" => "set" . ucfirst($reference->getName()) . "Ref",
            default => self::getMethodName($operation, $reference) . "Ref",
        };
    }
    private static function isSingle(EReference $reference): bool
    {
        return $reference->getCardinality()->getKind() == CardinalityKind::Single;
    }
}
