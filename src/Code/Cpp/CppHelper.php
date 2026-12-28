<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EEnumLiteral;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\ClassifierKind;
use Ssaezba\DataModel\Model\Visibility;
use Ssaezba\DataModel\Code\Dependencies\DependencyUse;
use Ssaezba\DataModel\Code\Dependencies\TypeDependencies;
use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\AppSupport\Utilities\Str;

class CppHelper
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

    public static function getPtrType(string $className): string
    {
        return "{$className}_Ptr";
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

    public static function getNamespace(EPackage $package): string
    {
        $path = $package->getParents();
        $path[] = $package->getName();

        return implode("::", $path);
    }

    public static function getMemberName(EStructuralElement $member): string
    {
        return lcfirst($member->getName()) . "_";
    }

    public static function getIncludeGuard(string $name): string
    {
        return strtoupper(Str::snake($name)) . "_HPP";
    }

    public static function getPackageHeaderName(EPackage $package): string
    {
        return $package->getName() . "EPackage";
    }

    /**
     * Generates header and source includes for a classifier, from the dependencies of the type
     * classified by use (see TypeDependencies):
     *  - parent types and types used by value (records, enumerations, native types): #include in the header;
     *  - types used through a pointer: forward declaration (in the <Pkg>EPackage.hpp header of its package);
     *  - types used in the implementation: #include in the .cpp file.
     *
     * @param EClassifier $classifier The classifier being generated
     * @param Node $headerIncludes The includes section of the .hpp
     * @param Node $srcIncludes The includes section of the .cpp
     * @param Node $srcDefs The defs section of the .cpp (for using namespace)
     * @param string|null $superName Name of the supertype (kept for compatibility, included as a parent)
     * @param string[] $systemHeaders System headers to include in the .hpp
     */
    public static function generateImports(
        EClassifier $classifier,
        Node $headerIncludes,
        Node $srcIncludes,
        Node $srcDefs,
        ?string $superName = null,
        array $systemHeaders = ["memory", "string", "vector", "map"],
        ?Node $headerDecls = null
    ): void
    {
        $typeName = $classifier->getName();
        $package = $classifier->getPackage();
        $packageHeader = self::getPackageHeaderName($package) . ".hpp";
        $dependencies = TypeDependencies::for($classifier);
        // --- Header includes ---
        foreach ($systemHeaders as $header) {
            $headerIncludes->addInclude($header, true);
        }
        // Native types: their required headers
        $native = [];
        foreach ($dependencies->getClassifiers(DependencyUse::Value | DependencyUse::Signature) as $used) {
            if ($used->getKind() == ClassifierKind::BasicType) {
                foreach (self::getNativeHeaders($used) as $header) {
                    $native[$header] = $header;
                }
            }
        }
        foreach ($native as $header) {
            $headerIncludes->addInclude($header, true);
        }
        $headerIncludes->addEmptyLine();
        $headerIncludes->addInclude($packageHeader);
        // Foreign package headers (for forward declarations and _Ptr typedefs)
        $ownPackage = $package->getFullName();
        $foreignPackages = [];
        foreach ($dependencies->getUses() as $entry) {
            $typePackage = $entry['classifier']->getPackage();
            if ($typePackage->getFullName() !== $ownPackage) {
                $foreignPackages[$typePackage->getFullName()] = $typePackage;
            }
        }
        foreach ($foreignPackages as $foreignPackage) {
            $headerIncludes->addInclude(self::getPackageHeaderName($foreignPackage) . ".hpp");
        }
        // Parent types and types used by value: complete type needed in the header
        $inHeader = [];
        foreach ($dependencies->getClassifiers(DependencyUse::Parent | DependencyUse::Value) as $used) {
            if ($used->getKind() != ClassifierKind::BasicType) {
                $inHeader[$used->getName()] = $used;
            }
        }
        if (!empty($inHeader)) {
            $headerIncludes->addEmptyLine();
            foreach ($inHeader as $used) {
                $headerIncludes->addInclude("{$used->getName()}.hpp");
            }
        }
        // Using namespace for foreign packages in the header
        if ($headerDecls && !empty($foreignPackages)) {
            foreach ($foreignPackages as $foreignPackage) {
                $headerDecls->addText("using namespace " . self::getNamespace($foreignPackage) . ";");
            }
            $headerDecls->addEmptyLine();
        }
        // --- Source includes ---
        $srcIncludes->addInclude("{$typeName}.hpp");
        $srcIncludes->addInclude("algorithm", true);
        foreach ($dependencies->getUses() as $entry) {
            $used = $entry['classifier'];
            if ($used->getKind() == ClassifierKind::BasicType || isset($inHeader[$used->getName()])) {
                continue;
            }
            $srcIncludes->addInclude("{$used->getName()}.hpp");
        }
        // --- Using namespace ---
        $srcDefs->addText("using namespace " . self::getNamespace($package) . ";");
        foreach ($foreignPackages as $foreignPackage) {
            $srcDefs->addText("using namespace " . self::getNamespace($foreignPackage) . ";");
        }
        $srcDefs->addEmptyLine();
    }

    /**
     * Headers required by the native C++ representation of a basic type (system headers: <header>)
     *
     * @return string[]
     */
    public static function getNativeHeaders(EClassifier $basicType): array
    {
        $native = $basicType->findInRepresentations("c++");
        return $native ? $native->getRequiredUrls() : [];
    }
}
