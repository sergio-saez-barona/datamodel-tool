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
     * Generates header and source includes for a classifier.
     *
     * @param EClassifier $classifier The classifier being generated
     * @param Node $headerIncludes The includes section of the .hpp
     * @param Node $srcIncludes The includes section of the .cpp
     * @param Node $srcDefs The defs section of the .cpp (for using namespace)
     * @param string|null $superName Name of the supertype (already included in .hpp), null if none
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

        // --- Header includes ---
        foreach ($systemHeaders as $header) {
            $headerIncludes->addInclude($header, true);
        }
        $headerIncludes->addEmptyLine();
        $headerIncludes->addInclude($packageHeader);

        // Foreign package headers (for _Ptr typedefs)
        $ownPackage = $package->getFullName();
        $foreignPackages = [];
        foreach ($classifier->getUsedTypes() as $typeRef) {
            $typePackage = $typeRef->getClassifier()->getPackage();
            if ($typePackage->getFullName() !== $ownPackage) {
                $foreignPackages[$typePackage->getFullName()] = $typePackage;
            }
        }
        foreach ($foreignPackages as $foreignPackage) {
            $headerIncludes->addInclude(self::getPackageHeaderName($foreignPackage) . ".hpp");
        }

        // Supertype header
        if ($superName) {
            $headerIncludes->addEmptyLine();
            $headerIncludes->addInclude("{$superName}.hpp");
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

        foreach ($classifier->getUsedTypes() as $typeRef) {
            $usedClassifier = $typeRef->getClassifier();
            if ($usedClassifier->getName() === $typeName) continue;
            if ($superName && $usedClassifier->getName() === $superName) continue;
            if ($usedClassifier->getKind() === ClassifierKind::BasicType) continue;
            $srcIncludes->addInclude("{$usedClassifier->getName()}.hpp");
        }

        // --- Using namespace ---
        $srcDefs->addText("using namespace " . self::getNamespace($package) . ";");
        foreach ($foreignPackages as $foreignPackage) {
            $srcDefs->addText("using namespace " . self::getNamespace($foreignPackage) . ";");
        }
        $srcDefs->addEmptyLine();
    }
}
