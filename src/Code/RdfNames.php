<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code;

use Ssaezba\DataModel\Input\CdmlParser;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EAnnotation;
use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EDetail;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EModelElement;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\ESpecification;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Support\Std;

/**
 * The names of the RDF serialization (annotations `rdf` and `cdml`) and the check of the annotations.
 *
 * | Annotation                   | Element           | Meaning                                                      |
 * |------------------------------|-------------------|--------------------------------------------------------------|
 * | `rdf::vocabulary = alias`    | package           | extension (vocabulary) of the default names                  |
 * | `rdf::type = "name"`         | class, record     | RDF type, instead of `<vocabulary><Class>`                   |
 * | `rdf::property = "name"`     | attribute, reference | RDF property, instead of `<vocabulary><member>`           |
 * | `rdf::path = "/products/"`   | class             | path of the URI of the instances (needs a key attribute)     |
 * | `cdml::key = true`           | attribute         | primary key of the class (see EAttribute::isKey())           |
 *
 * A name is a full URI (it has `://`), `prefix:local` (the prefix is the alias of an extension) or a local name of the
 * vocabulary of the package.
 *
 * The rest of the code reads the key with EAttribute::isKey() and EClassType::findKeyAttribute() only, so a key that is
 * not an annotation in the future changes those two operations and the checks of check().
 */
final class RdfNames
{
    public const RdfAlias = 'rdf';
    public const CdmlAlias = 'cdml';
    public const RdfURL = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';
    public const CdmlURL = 'https://github.com/sergio-saez-barona/datamodel-tool/cdml';

    private function __construct()
    {
    }

    /**
     * True if the model element has any `rdf` or `cdml` annotation
     */
    private static function hasAnnotations(EModelElement $element): bool
    {
        return $element->findInAnnotations(self::RdfAlias) !== null || $element->findInAnnotations(self::CdmlAlias) !== null;
    }

    /**
     * True if the package uses the RDF annotations or the key
     */
    public static function isUsed(EPackage $package): bool
    {
        if (self::hasAnnotations($package)) {
            return true;
        }
        foreach ($package->getTypes() as $type) {
            if (self::hasAnnotations($type)) {
                return true;
            }
            foreach (self::membersOf($type) as $member) {
                if (self::hasAnnotations($member)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Attributes, references and operations of a type
     *
     * @return EModelElement[]
     */
    private static function membersOf(EClassifier $type): array
    {
        $members = [];
        if ($type instanceof EClassType) {
            array_push($members, ...array_values($type->getAttributes()), ...array_values($type->getReferences()),
                ...array_values($type->getOperations()));
        } elseif ($type instanceof ERecordType) {
            array_push($members, ...array_values($type->getAttributes()), ...array_values($type->getOperations()));
        } elseif ($type instanceof \Ssaezba\DataModel\Model\EInterfaceType) {
            array_push($members, ...array_values($type->getOperations()));
        }
        return $members;
    }

    /*****************************************************************************
     * Names
     *****************************************************************************/

    public static function isAbsoluteURI(string $uri): bool
    {
        return preg_match('~^[A-Za-z][A-Za-z0-9+.-]*:[^\s]+$~', $uri) === 1;
    }

    public static function isXMLName(string $name): bool
    {
        return preg_match('~^[A-Za-z_][A-Za-z0-9_.-]*$~', $name) === 1;
    }

    /**
     * The specification (file) of a package, where its extensions are declared
     */
    private static function specificationOf(EPackage $package): ?ESpecification
    {
        $container = $package->getEContainer();
        return $container instanceof ESpecification ? $container : null;
    }

    /**
     * URL of the extension (vocabulary) with an alias, null if it is not declared
     */
    public static function extensionURL(EPackage $package, string $alias): ?string
    {
        return self::specificationOf($package)?->findInExtensions($alias)?->getUrl();
    }

    /**
     * Alias of the vocabulary of a package (`rdf::vocabulary`), null if it has none
     */
    public static function vocabularyAlias(EPackage $package): ?string
    {
        return $package->findAnnotationValue(self::RdfAlias, 'vocabulary');
    }

    /**
     * URL of the vocabulary of a package, null if it has none
     */
    public static function vocabularyURL(EPackage $package): ?string
    {
        $alias = self::vocabularyAlias($package);
        return $alias === null ? null : self::extensionURL($package, $alias);
    }

    /**
     * The URI of a name of an annotation (see the class comment)
     *
     * @throws \InvalidArgumentException with the message of the error if the name is not valid
     */
    public static function nameToURI(EPackage $package, string $name, string $annotation): string
    {
        if (str_contains($name, '://')) {
            if (!self::isAbsoluteURI($name)) {
                throw new \InvalidArgumentException("The URI '{$name}' of '{$annotation}' is not an absolute URI");
            }
            $local = self::localName($name);
            $uri = $name;
        } elseif (str_contains($name, ':')) {
            [$prefix, $local] = explode(':', $name, 2);
            $url = self::extensionURL($package, $prefix);
            if ($url === null) {
                throw new \InvalidArgumentException(
                    "Unknown prefix '{$prefix}' in '{$annotation}'. Declare it with: extension \"<uri>\" as {$prefix};");
            }
            if (!self::isAbsoluteURI($url)) {
                throw new \InvalidArgumentException("The URI '{$url}' of the extension '{$prefix}' is not an absolute URI");
            }
            $uri = $url . $local;
        } else {
            $vocabulary = self::vocabularyURL($package);
            if ($vocabulary === null) {
                throw new \InvalidArgumentException("'{$annotation} = \"{$name}\"' needs 'rdf::vocabulary' in the package");
            }
            $local = $name;
            $uri = $vocabulary . $name;
        }
        if (!self::isXMLName($local)) {
            throw new \InvalidArgumentException(
                "'{$name}' cannot be written in RDF/XML: the local name '{$local}' is not a valid XML name");
        }
        return $uri;
    }

    /**
     * What follows the last '#' or '/' of a URI
     */
    public static function localName(string $uri): string
    {
        $position = max((int)strrpos($uri, '#'), (int)strrpos($uri, '/'));
        return substr($uri, $position + 1);
    }

    /**
     * RDF type of a class or record, null if it has no annotation and the package has no vocabulary
     */
    public static function typeURI(EClassifier $type): ?string
    {
        $package = $type->getPackage();
        $name = $type->findAnnotationValue(self::RdfAlias, 'type');
        if ($name !== null) {
            return self::nameToURI($package, $name, 'rdf::type');
        }
        $vocabulary = self::vocabularyURL($package);
        return $vocabulary === null ? null : $vocabulary . $type->getName();
    }

    /**
     * RDF property of an attribute or reference, null if it has no annotation and the package has no vocabulary
     */
    public static function propertyURI(EStructuralElement $member): ?string
    {
        $package = $member->getContainer()->getPackage();
        $name = $member->findAnnotationValue(self::RdfAlias, 'property');
        if ($name !== null) {
            return self::nameToURI($package, $name, 'rdf::property');
        }
        $vocabulary = self::vocabularyURL($package);
        return $vocabulary === null ? null : $vocabulary . $member->getName();
    }

    /**
     * Path of the URI of the instances of a class (`rdf::path`), null if it has none
     */
    public static function pathOf(EClassType $class): ?string
    {
        return $class->findAnnotationValue(self::RdfAlias, 'path');
    }

    /**
     * Namespaces (prefix => URL) that the package uses: its vocabulary and the extensions of the prefixes it has written
     *
     * @return array<string, string>
     */
    public static function namespacesOf(EPackage $package): array
    {
        $namespaces = [];
        $alias = self::vocabularyAlias($package);
        if ($alias !== null && ($url = self::extensionURL($package, $alias)) !== null) {
            $namespaces[$alias] = $url;
        }
        $elements = [$package, ...array_values($package->getTypes())];
        foreach ($package->getTypes() as $type) {
            array_push($elements, ...self::membersOf($type));
        }
        foreach ($elements as $element) {
            foreach (['type', 'property'] as $detail) {
                $name = $element->findAnnotationValue(self::RdfAlias, $detail);
                if ($name !== null && !str_contains($name, '://') && str_contains($name, ':')) {
                    $prefix = explode(':', $name, 2)[0];
                    if (($url = self::extensionURL($package, $prefix)) !== null) {
                        $namespaces[$prefix] = $url;
                    }
                }
            }
        }
        return $namespaces;
    }

    /*****************************************************************************
     * Check
     *****************************************************************************/

    private const Details = [
        self::RdfAlias => ['vocabulary', 'type', 'path', 'property'],
        self::CdmlAlias => ['key'],
    ];

    /**
     * Where each detail is valid (description used in the message) and the test of the element
     *
     * @return array{string, callable(EModelElement): bool}
     */
    private static function validElement(string $annotation, string $detail): array
    {
        return match ("{$annotation}::{$detail}") {
            'rdf::vocabulary' => ['a package', fn($e) => $e instanceof EPackage],
            'rdf::type' => ['a class or record', fn($e) => $e instanceof EClassType || $e instanceof ERecordType],
            'rdf::path' => ['a class', fn($e) => $e instanceof EClassType],
            'rdf::property' => ['an attribute or reference', fn($e) => $e instanceof EAttribute || $e instanceof EReference],
            'cdml::key' => ['an attribute', fn($e) => $e instanceof EAttribute],
        };
    }

    /**
     * Checks the `rdf` and `cdml` annotations of a package. A package without them is not checked
     */
    public static function check(EPackage $package): void
    {
        if (!self::isUsed($package)) {
            return;
        }
        $elements = [$package, ...array_values($package->getTypes())];
        foreach ($package->getTypes() as $type) {
            array_push($elements, ...self::membersOf($type));
        }
        foreach ($elements as $element) {
            self::checkElement($package, $element);
        }
        foreach ($package->getTypes() as $type) {
            if ($type instanceof EClassType) {
                self::checkKeys($type);
                self::checkProperties($type);
            } elseif ($type instanceof ERecordType) {
                self::checkProperties($type);
            }
        }
        self::checkTypes($package);
    }

    private static function checkElement(EPackage $package, EModelElement $element): void
    {
        foreach ([self::RdfAlias, self::CdmlAlias] as $alias) {
            /** @var EAnnotation|null $annotation */
            $annotation = $element->findInAnnotations($alias);
            if ($annotation === null) {
                continue;
            }
            foreach ($annotation->getDetails() as $detail) {
                $key = $detail->getKey();
                if (!in_array($key, self::Details[$alias], true)) {
                    CdmlParser::error($detail, "Annotation '{$alias}' has no detail '{$key}' (valid: "
                        . implode(', ', self::Details[$alias]) . ")");
                }
                [$where, $test] = self::validElement($alias, $key);
                if (!$test($element)) {
                    CdmlParser::error($detail, "Detail '{$alias}::{$key}' is only valid in {$where}");
                }
                self::checkDetail($package, $element, $detail, "{$alias}::{$key}");
            }
        }
    }

    private static function checkDetail(EPackage $package, EModelElement $element, EDetail $detail, string $name): void
    {
        $value = $detail->getValue();
        switch ($name) {
            case 'rdf::vocabulary':
                $url = self::extensionURL($package, $value);
                if ($url === null) {
                    CdmlParser::error($detail, "Vocabulary '{$value}' is not declared: add extension \"<uri>\" as {$value};");
                } elseif (!self::isAbsoluteURI($url)) {
                    CdmlParser::error($detail, "The URI '{$url}' of the extension '{$value}' is not an absolute URI");
                }
                break;
            case 'rdf::type':
            case 'rdf::property':
                self::checkSerialized($element, $detail, $name);
                try {
                    self::nameToURI($package, $value, $name);
                } catch (\InvalidArgumentException $e) {
                    CdmlParser::error($detail, $e->getMessage());
                }
                break;
            case 'rdf::path':
                if (!$element instanceof EClassType) {
                    break;
                }
                self::checkSerialized($element, $detail, $name);
                if (!str_starts_with($value, '/') || !str_ends_with($value, '/') || $element->findKeyAttribute() === null) {
                    CdmlParser::error($detail, "'rdf::path' needs a key attribute and must start and end with '/'");
                }
                break;
            case 'cdml::key':
                if ($value !== 'true') {
                    CdmlParser::error($detail, "'cdml::key' only accepts the value true");
                }
                break;
        }
    }

    /**
     * An annotation of RDF has no effect in an element that is not serialized
     */
    private static function checkSerialized(EModelElement $element, EDetail $detail, string $name): void
    {
        $what = null;
        if ($element instanceof EClassType) {
            $what = $element->isTransient() ? 'a transient class' : (!$element->isSerializable() ? 'a class that is not serializable' : null);
        } elseif ($element instanceof ERecordType) {
            $what = $element->isTransient() ? 'a transient record' : null;
        } elseif ($element instanceof EStructuralElement) {
            $kind = $element instanceof EAttribute ? 'attribute' : 'reference';
            $what = $element->isTransient() ? "a transient {$kind}" : ($element->isDerived() ? "a derived {$kind}" : null);
        }
        if ($what !== null) {
            CdmlParser::error($detail, "'{$name}' has no effect in {$what}");
        }
    }

    /**
     * The key attributes of a class: the constraints of the attribute, and one key per class (counting the inherited one)
     */
    private static function checkKeys(EClassType $class): void
    {
        $own = [];
        foreach ($class->getAttributes() as $attribute) {
            if ($attribute->findAnnotationValue(self::CdmlAlias, 'key') === null) {
                continue;
            }
            $cardinality = $attribute->getCardinality();
            if ($attribute->isTransient() || $attribute->isDerived() || $attribute->isAlias()
                    || $cardinality->getKind() !== CardinalityKind::Single) {
                CdmlParser::error($attribute, "Key attribute '{$attribute->getName()}' must be a single non-derived EString attribute of a class");
            }
            if ($attribute->getType()->getLocalName() !== Std::EString) {
                CdmlParser::error($attribute, "Key attribute '{$attribute->getName()}' of '{$class->getName()}' must be of type EString (it is '"
                    . $attribute->getType()->getName() . "')");
            }
            $own[] = $attribute;
        }
        $inherited = $class->getParentClass()?->findKeyAttribute();
        if (count($own) > 1) {
            CdmlParser::error($own[1], "Class '{$class->getName()}' has two key attributes: '{$own[0]->getName()}' and '{$own[1]->getName()}'");
        } elseif (count($own) === 1 && $inherited !== null) {
            CdmlParser::error($own[0], "Class '{$class->getName()}' has two key attributes: '{$inherited->getName()}' and '{$own[0]->getName()}'");
        }
    }

    /**
     * Attributes of records cannot be keys
     */
    private static function checkRecordKeys(ERecordType $record): void
    {
        foreach ($record->getAttributes() as $attribute) {
            if ($attribute->findAnnotationValue(self::CdmlAlias, 'key') !== null) {
                CdmlParser::error($attribute, "Key attribute '{$attribute->getName()}' must be a single non-derived EString attribute of a class");
            }
        }
    }

    /**
     * Two members of a class (with the inherited ones) cannot be the same RDF property
     */
    private static function checkProperties(EClassifier $type): void
    {
        if ($type instanceof ERecordType) {
            self::checkRecordKeys($type);
        }
        if ($type instanceof EClassType && (!$type->isSerializable() || $type->isTransient())) {
            return;
        }
        $seen = [];
        $classes = [];
        for ($class = $type; $class !== null; $class = $class instanceof EClassType ? $class->getParentClass() : null) {
            $classes[] = $class;
        }
        foreach (array_reverse($classes) as $class) {
            $members = $class instanceof EClassType
                ? [...array_values($class->getAttributes()), ...array_values($class->getReferences())]
                : array_values($class->getAttributes());
            foreach ($members as $member) {
                if ($member->isTransient() || $member->isDerived()) {
                    continue;
                }
                if ($member instanceof EReference && ($member->isRefinement()
                        || (!empty($member->getTarget()) && $member->getRelationKind() === ReferenceRelationship::Normal))) {
                    continue;
                }
                try {
                    $uri = self::propertyURI($member);
                } catch (\InvalidArgumentException) {
                    continue;
                }
                if ($uri === null) {
                    continue;
                }
                if (isset($seen[$uri])) {
                    CdmlParser::error($member, "Attributes '{$seen[$uri]}' and '{$member->getName()}' of '{$type->getName()}' map to the same RDF property '{$uri}'");
                }
                $seen[$uri] = $member->getName();
            }
        }
    }

    /**
     * Two types of a package cannot be the same RDF type
     */
    private static function checkTypes(EPackage $package): void
    {
        $seen = [];
        foreach ($package->getTypes() as $type) {
            $serialized = ($type instanceof EClassType && $type->isSerializable() && !$type->isTransient())
                || ($type instanceof ERecordType && !$type->isTransient());
            if (!$serialized) {
                continue;
            }
            try {
                $uri = self::typeURI($type);
            } catch (\InvalidArgumentException) {
                continue;
            }
            if ($uri === null) {
                continue;
            }
            if (isset($seen[$uri])) {
                CdmlParser::error($type, "Classes '{$seen[$uri]}' and '{$type->getName()}' map to the same RDF type '{$uri}'");
            }
            $seen[$uri] = $type->getName();
        }
    }
}
