<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Code\Dependencies\DependencyUse;
use Ssaezba\DataModel\Code\Dependencies\TypeDependencies;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\ClassifierKind;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EEnumLiteral;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\AppSupport\Utilities\Str;
use Ssaezba\PhpFastCode\Core\TextBlock;

class AdaHelper
{
    private static bool $splitPackages = true;

    /** Full name of the package being generated */
    private static string $currentPackage = "";

    public static function setCurrentPackage(string $fullName): void
    {
        self::$currentPackage = $fullName;
    }

    public static function setSplitPackages(bool $split): void
    {
        self::$splitPackages = $split;
    }

    public static function isSplitPackages(): bool
    {
        return self::$splitPackages;
    }

    public static function getTypeName(EClassType $classType): string
    {
        return Str::pascal($classType->getName()) . "_Type";
    }

    public static function getAccessName(EClassType $classType): string
    {
        return Str::pascal($classType->getName()) . "_Access";
    }

    public static function getRecordName(ERecordType $record): string
    {
        return Str::pascal($record->getName()) . "_Type";
    }

    public static function getEnumName(EEnumType $enumType): string
    {
        return Str::pascal($enumType->getName());
    }

    public static function getEnumIdentifier(EEnumLiteral $literal): string
    {
        return Str::pascal($literal->getName());
    }

    public static function getMethodName(string $operation, EStructuralElement $eStructuralElement): string
    {
        $prefix = match ($operation) {
            "get", "set", "unset" => self::getPrefix($eStructuralElement, $operation),
            "add" => self::getPrefix($eStructuralElement, $operation, "addTo"),
            "find" => self::getPrefix($eStructuralElement, $operation, "findIn"),
            "remove" => self::getPrefix($eStructuralElement, $operation, "removeFrom"),
            "delete" => self::getPrefix($eStructuralElement, $operation, "deleteFrom"),
            default => $operation
        };

        return Str::pascal($prefix . ucfirst($eStructuralElement->getName()));
    }

    public static function getPrefix(EStructuralElement $eStructuralElement, string $operation, string $default = ""): string
    {
        $default = $default ?: $operation;
        return ($value = $eStructuralElement->findAnnotationValue("eData", $operation)) ? $value : $default;
    }

    public static function getPackageName(EPackage $package): string
    {
        $path = $package->getParents();
        $path[] = $package->getName();

        return implode(".", array_map([Str::class, 'pascal'], $path));
    }

    public static function getMemberName(EStructuralElement $member): string
    {
        return Str::pascal($member->getName());
    }

    /**
     * Returns the parameter name for access methods with suffix to avoid keyword conflicts.
     * Attributes: Name_Value, References: Name_Reference
     */
    public static function getParamName(EStructuralElement $member): string
    {
        $baseName = Str::pascal($member->getName());

        if ($member instanceof \Ssaezba\DataModel\Model\EReference) {
            return $baseName . "_Reference";
        }

        return $baseName . "_Value";
    }

    /**
     * Returns the record field name with suffix to avoid Ada keyword conflicts.
     * Attributes: Name_Field, Name_Field_Array, Name_Field_Map
     * References: Name_Ref, Name_Ref_Array, Name_Ref_Map
     */
    public static function getFieldName(EStructuralElement $member): string
    {
        $baseName = Str::pascal($member->getName());

        if ($member instanceof \Ssaezba\DataModel\Model\EReference) {
            $suffix = "_Ref";
        } else {
            $suffix = "_Field";
        }

        $cardinality = $member->getCardinality();
        if ($cardinality instanceof \Ssaezba\DataModel\Model\ArrayCardinality) {
            $suffix .= "_Array";
        } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            $suffix .= "_Map";
        }

        return $baseName . $suffix;
    }

    public static function getOperationName(\Ssaezba\DataModel\Model\EOperation $operation): string
    {
        return Str::pascal($operation->getName());
    }

    public static function getParameterName(\Ssaezba\DataModel\Model\EParameter $parameter): string
    {
        return Str::pascal($parameter->getName());
    }

    public static function getFileName(string $packageName): string
    {
        return strtolower(str_replace(".", "-", $packageName));
    }

    /**
     * Returns true if the native Ada type needs String<->Unbounded_String conversion
     * in getters/setters
     */
    public static function needsStringConversion(\Ssaezba\DataModel\Model\EClassifier $classifier): bool
    {
        if ($classifier->getKind() != \Ssaezba\DataModel\Model\ClassifierKind::BasicType) {
            return false;
        }
        $native = $classifier->findInRepresentations("ada");
        return $native && $native->getNativeType() === "Unbounded_String";
    }

    /**
     * Returns the Ada package name for a vector instantiation.
     * e.g. "Boolean_Vectors" for a vector of Boolean
     */
    public static function getVectorPackageName(string $elementType): string
    {
        return Str::pascal($elementType) . "_Vectors";
    }

    /**
     * Returns the Ada package name for a map instantiation.
     * e.g. "Foo_Maps" for a map of Foo
     */
    public static function getMapPackageName(string $elementType): string
    {
        return Str::pascal($elementType) . "_Maps";
    }

    /**
     * Name of the Ada unit (package) with the declarations of a classifier: the child package of the
     * package for classes and records, the root package of the model package for enumerations (and for
     * everything when the packages are not split)
     */
    public static function getUnitName(EClassifier $classifier): string
    {
        $packageName = self::getPackageName($classifier->getPackage());
        $kind = $classifier->getKind();
        // The packages that are not being generated (e.g. ECore) are assumed to be split (the default)
        $split = self::isSplitPackages() || $classifier->getPackage()->getFullName() !== self::$currentPackage;
        if ($split && ($kind == ClassifierKind::ClassType || $kind == ClassifierKind::RecordType)) {
            return $packageName . "." . Str::pascal($classifier->getName());
        }
        return $packageName;
    }

    /**
     * Name of the access type of a class qualified with its unit: it can be used in a unit that
     * only has a limited with clause for it
     */
    public static function getQualifiedAccessName(EClassType $classType): string
    {
        return self::getUnitName($classType) . "." . self::getAccessName($classType);
    }

    /**
     * Name of the root package of the core types (it instantiates the containers of the basic types)
     */
    public static function getCorePackageName(): string
    {
        return "ECore";
    }

    /**
     * Name of the root package of the model package of a classifier
     */
    public static function getIndexTypeName(): string
    {
        return self::getCorePackageName() . ".Collection_Index";
    }

    /**
     * Creates the file of the subunit (separate) of a subprogram of the body of a unit, where the
     * hand-written code goes: <unit>-<subprogram>.adb (the GNAT convention is one subunit per file)
     */
    public static function addSeparateFile(string $unitName, string $subprogram): TextBlock
    {
        $file = CodeView::at("root")->addAdaSeparateFile(
            self::getFileName($unitName . "." . $subprogram), "", true, false);
        return $file->at("code");
    }

    /**
     * Generates with/use clauses from the dependencies of the classifier classified by use:
     *  - parent types and types used by value: with (and use) in the spec;
     *  - types used through access types: limited with in the spec (this breaks the circular
     *    dependencies between units) and with in the body;
     *  - types used only in the implementation: with in the body.
     *
     * @param TextBlock|null $bodyWiths with clauses of the body; null if the classifier has no body
     */
    public static function generateImports(
        EClassifier $classifier,
        TextBlock   $withs,
        bool        $needContainers = true,
        ?TextBlock  $bodyWiths = null
    ): void
    {
        $selfUnit = self::getUnitName($classifier);
        $ownRoot = self::getPackageName($classifier->getPackage());
        $dependencies = TypeDependencies::for($classifier);
        $addedWiths = [];
        $addedBody = [];
        $usesBasicTypes = false;
        foreach ($dependencies->getUses() as $entry) {
            /** @var EClassifier $used */
            $used = $entry['classifier'];
            $uses = $entry['uses'];
            $kind = $used->getKind();
            if ($kind == ClassifierKind::InterfaceType) {
                // Interfaces do not generate units in Ada
                continue;
            }
            // Basic types: add required packages (e.g. Interfaces)
            if ($kind == ClassifierKind::BasicType) {
                $usesBasicTypes = true;
                $native = $used->findInRepresentations("ada");
                if ($native) {
                    foreach ($native->getRequiredUrls() as $url) {
                        if (!isset($addedWiths[$url])) {
                            $withs->addWith($url, true);
                            $addedWiths[$url] = true;
                        }
                    }
                }
                continue;
            }
            $unit = self::getUnitName($used);
            if ($unit === $selfUnit) {
                continue;
            }
            if ($kind == ClassifierKind::EnumType) {
                // The declarations of the parent package are visible in its child units
                if ($unit === $ownRoot || str_starts_with($selfUnit, $unit . ".")) {
                    continue;
                }
            }
            if ($uses & (DependencyUse::Parent | DependencyUse::Value)) {
                if (!isset($addedWiths[$unit])) {
                    $withs->addWith($unit, true);
                    $addedWiths[$unit] = true;
                }
            } elseif ($uses & (DependencyUse::Reference | DependencyUse::Signature)) {
                if (!isset($addedWiths["limited " . $unit])) {
                    $withs->addText("limited with {$unit};");
                    $addedWiths["limited " . $unit] = true;
                }
                if ($bodyWiths && !isset($addedBody[$unit])) {
                    $bodyWiths->addWith($unit);
                    $addedBody[$unit] = true;
                }
            } elseif ($bodyWiths && !isset($addedBody[$unit])) {
                $bodyWiths->addWith($unit);
                $addedBody[$unit] = true;
            }
        }
        // The containers of the basic types are instantiated in the core package
        $core = self::getCorePackageName();
        // (and the index type of every vector)
        if ($needContainers && $selfUnit !== $core && !str_starts_with($selfUnit, $core . ".") && !isset($addedWiths[$core])) {
            $withs->addWith($core);
            $addedWiths[$core] = true;
        }
        // The containers are instantiated for each type
        if ($needContainers) {
            $withs->addWith("Ada.Containers.Vectors");
            $withs->addWith("Ada.Containers.Indefinite_Ordered_Maps");
        }
    }
}
