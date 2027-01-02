<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Output\Cdml;

use Ssaezba\DataModel\Model\ArrayCardinality;
use Ssaezba\DataModel\Model\DataKind;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EAttributeInit;
use Ssaezba\DataModel\Model\EAttributeListValue;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EClassValue;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\ELiteralValue;
use Ssaezba\DataModel\Model\ENamedElement;
use Ssaezba\DataModel\Model\EObjectValue;
use Ssaezba\DataModel\Model\EOperation;
use Ssaezba\DataModel\Model\EModelElement;
use Ssaezba\DataModel\Model\EParameter;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ERecordValue;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\EReferenceInit;
use Ssaezba\DataModel\Model\EReferenceListValue;
use Ssaezba\DataModel\Model\ESpecification;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\ETypeExpressionValue;
use Ssaezba\DataModel\Model\ETypeReference;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\LiteralKind;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\NativeKind;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\Permission;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\ReferenceResolution;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\Visibility;
use Ssaezba\ParserSupport\ParserNode;
use Ssaezba\PhpFastCode\Cdml\CdmlValue;
use Ssaezba\PhpFastCode\Core\Node;

/**
 * Writes a CDML specification as CDML text, with the nodes of the CDML language of php-fast-code.
 *
 * The text is the canonical layout of the model: the same model always gives the same text. It reads back as the
 * same model, with its documentation comments (`/** *\/`). What the model does not keep is lost: normal comments,
 * the order of the members of different kinds that the source did not write in the canonical order, and the way
 * the values were written (`true` or `True`...).
 *
 * The members of a class are written in the order they have in the source.
 */
class CdmlWriter
{
    /** @var string[] Aliases of the imports that every file has (configuration `cdml.imports`) */
    private array $implicitAliases;

    /** @var string[] Names of the types of the package that is being written */
    private array $localTypes = [];

    /** The package that is being written is transient, and so is everything it contains */
    private bool $packageTransient = false;

    /** Name of the package that is being written: the alias of its own types */
    private string $packageName = "";

    /**
     * @param array<string, string> $implicitImports Alias => file name of the imports that every file has
     *        (configuration `cdml.imports`)
     * @param array<string, string> $implicitExtensions Name => URL of the extensions that every file has
     *        (configuration `cdml.extensions`)
     */
    public function __construct(
        private readonly array $implicitImports = [],
        private readonly array $implicitExtensions = []
    ) {
        $this->implicitAliases = array_keys($implicitImports);
    }

    /**
     * Fills a file node (`CodeFactory::create("file", ...)` of the language cdml) with the specification
     */
    public function write(ESpecification $specification, Node $file): void
    {
        foreach ($specification->getImports() as $import) {
            if (($this->implicitImports[$import->getAlias()] ?? null) === $import->getFilename()) {
                continue;
            }
            $file->at("imports")->addImport($import->getFilename(), $import->getAlias());
        }
        foreach ($specification->getExtensions() as $extension) {
            if (($this->implicitExtensions[$extension->getName()] ?? null) === $extension->getUrl()) {
                continue;
            }
            $file->at("extensions")->addExtension($extension->getUrl(), $extension->getName());
        }
        $this->writePackage($specification->getPackage(), $file->at("package"));
    }

    private function writePackage(\Ssaezba\DataModel\Model\EPackage $package, Node $section): void
    {
        $this->localTypes = array_keys($package->getTypes());
        $this->packageName = $package->getName();
        $this->packageTransient = $package->isTransient();
        $name = implode(".", [...$package->getParents(), $package->getName()]);
        $node = $section->addPackage($name, $package->isTransient());
        $this->decorate($node, $package);
        foreach ($this->inSourceOrder($package->getTypes()) as $type) {
            match (true) {
                $type instanceof EClassType => $this->writeClass($node, $type),
                $type instanceof EInterfaceType => $this->writeInterface($node, $type),
                $type instanceof ERecordType => $this->writeRecord($node, $type),
                $type instanceof EBasicType => $this->writeBasicType($node, $type),
                $type instanceof EEnumType => $this->writeEnum($node, $type),
            };
        }
    }

    /**
     * Documentation and annotations
     */
    private function decorate(Node $node, ENamedElement $element): void
    {
        if ($element->getDocumentation() !== "") {
            $node->setDoc($this->documentation($element->getDocumentation()));
        }
        if ($element instanceof EModelElement && method_exists($node, "annotate")) {
            foreach ($element->getAnnotations() as $annotation) {
                $details = [];
                foreach ($annotation->getDetails() as $detail) {
                    $details[$detail->getKey()] = $detail->getValue();
                }
                $node->annotate($annotation->getName(), $details);
            }
        }
    }

    private function documentation(string $text): string
    {
        return implode("\n", array_map("trim", explode("\n", $text)));
    }

    /**
     * Elements sorted as they are in the source (line and column of their first token)
     *
     * @param ParserNode[] $elements
     * @return ParserNode[]
     */
    private function inSourceOrder(array $elements): array
    {
        $elements = array_values($elements);
        usort($elements, fn(ParserNode $a, ParserNode $b) => [$a->getTokenLine(), $a->getTokenColumn()]
            <=> [$b->getTokenLine(), $b->getTokenColumn()]);
        return $elements;
    }

    private function writeClass(Node $package, EClassType $class): void
    {
        // The root class is the implicit super type
        $superType = $class->getSuperType();
        $root = is_null($superType) || $this->type($superType) === "EClass" && !in_array("EClass", $this->localTypes);
        $node = $package->addClass($class->getName(), $root ? "" : $this->type($superType));
        $this->decorate($node, $class);
        foreach ($class->getInterfaces() as $interface) {
            $node->addInterface($this->type($interface));
        }
        $node->setAbstract($class->isAbstract())->setFinal($class->isFinal())
            ->setSingleton($class->isSingleton())->setTransient($class->isTransient() && !$this->packageTransient);
        $this->writeMembers($node, $this->merge($class->getAttributes(), $class->getReferences(),
            $class->getOperations(), $class->getAttributeInits(), $class->getReferenceInits()));
    }

    private function writeInterface(Node $package, EInterfaceType $interface): void
    {
        $superType = $interface->getSuperType();
        $node = $package->addInterface($interface->getName(), is_null($superType) ? "" : $this->type($superType));
        $this->decorate($node, $interface);
        $node->setVirtual($interface->isVirtual());
        $this->writeMembers($node, $interface->getOperations());
    }

    private function writeRecord(Node $package, ERecordType $record): void
    {
        $node = $package->addRecord($record->getName());
        $this->decorate($node, $record);
        $this->writeMembers($node, $this->merge($record->getAttributes(), $record->getOperations(),
            $record->getAttributeInits()));
    }

    /**
     * The elements of several lists, which are indexed by name: the same name can be in more than one list
     *
     * @param ParserNode[] ...$lists
     * @return ParserNode[]
     */
    private function merge(array ...$lists): array
    {
        return array_merge(...array_map("array_values", $lists));
    }

    /**
     * @param ParserNode[] $members
     */
    private function writeMembers(Node $node, array $members): void
    {
        foreach ($this->inSourceOrder($members) as $member) {
            match (true) {
                $member instanceof EAttribute => $this->writeAttribute($node, $member),
                $member instanceof EReference => $this->writeReference($node, $member),
                $member instanceof EOperation => $this->writeOperation($node, $member),
                $member instanceof EAttributeInit => $this->decorate(
                    $node->addAttributeInit($member->getName(), $this->attributeValue($member->getExpression())),
                    $member),
                $member instanceof EReferenceInit => $this->decorate(
                    $node->addReferenceInit($member->getName(), $this->referenceValue($member->getExpression())),
                    $member),
            };
        }
    }

    private function writeAttribute(Node $class, EAttribute $attribute): void
    {
        $initValue = $attribute->getInitValue();
        $node = $class->addAttribute($attribute->getName(), $this->type($attribute->getType()),
            $this->cardinality($attribute->getCardinality()),
            is_null($initValue) ? null : $this->attributeValue($initValue->getExpression()));
        $this->decorate($node, $attribute);
        $this->structuralFlags($node, $attribute);
        if ($attribute->isAlias()) {
            $node->setAlias($attribute->getAliasMember(), $attribute->getAliasField());
        }
    }

    private function writeReference(Node $class, EReference $reference): void
    {
        $relation = match ($reference->getRelationKind()) {
            ReferenceRelationship::Containment => "=>",
            ReferenceRelationship::Owner => "->>",
            default => "->",
        };
        $node = $class->addReference($reference->getName(), $this->type($reference->getType()),
            $this->cardinality($reference->getCardinality()), $relation);
        $this->decorate($node, $reference);
        $this->structuralFlags($node, $reference);
        if (!empty($reference->getTarget())) {
            $node->setTarget($reference->getTarget());
        }
        if ($reference->isRefinement()) {
            $node->setRefines($reference->getRefinedReference());
        }
        $resolution = match ($reference->getResolutionKind()) {
            ReferenceResolution::Volatile => "volatile",
            ReferenceResolution::Lazy => "lazy",
            ReferenceResolution::Remote => "remote",
            default => "",
        };
        if ($resolution !== "") {
            $node->setResolution($resolution);
        }
        if (!is_null($reference->getInitValue())) {
            $node->setValue($this->referenceValue($reference->getInitValue()->getExpression()));
        }
    }

    private function structuralFlags(Node $node, EStructuralElement $element): void
    {
        if ($element->getVisibility() !== Visibility::Public) {
            $node->setVisibility(Visibility::toString($element->getVisibility()));
        }
        // Members of a transient package, and the derived ones, are transient already
        $implied = $this->packageTransient || $element->isDerived();
        $node->setTransient($element->isTransient() && !$implied)->setDerived($element->isDerived());
        match ($element->getPermissionKind()) {
            Permission::ReadOnly => $node->setPermission("readonly"),
            Permission::WriteOnly => $node->setPermission("writeonly"),
            default => null,
        };
    }

    private function writeOperation(Node $owner, EOperation $operation): void
    {
        $returnType = $operation->getType();
        $node = $owner->addOperation($operation->getName(), is_null($returnType) ? "" : $this->type($returnType),
            is_null($returnType) ? "" : $this->cardinality($operation->getCardinality()),
            $operation->getReturnKind() === DataKind::Reference ? "->" : ":");
        $this->decorate($node, $operation);
        if ($operation->getVisibility() !== Visibility::Public) {
            $node->setVisibility(Visibility::toString($operation->getVisibility()));
        }
        $node->setAbstract($operation->isAbstract())->setFinal($operation->isFinal())
            ->setStatic($operation->isStatic());
        foreach ($operation->getParameters() as $parameter) {
            $this->writeParameter($node, $parameter);
        }
    }

    private function writeParameter(Node $operation, EParameter $parameter): void
    {
        $direction = match ($parameter->getDirection()) {
            ParameterDirection::Inout => "inout",
            ParameterDirection::Out => "out",
            default => "",
        };
        $default = $parameter->getDefaultValue();
        $node = $operation->addParameter($parameter->getName(), $this->type($parameter->getType()),
            $this->cardinality($parameter->getCardinality()), $direction,
            $parameter->getDataKind() === DataKind::Reference ? "->" : ":",
            is_null($default) ? null : $this->literal($default->getExpression()));
        $this->decorate($node, $parameter);
    }

    private function writeBasicType(Node $package, EBasicType $type): void
    {
        $node = $package->addBasicType($type->getName());
        $this->decorate($node, $type);
        foreach ($this->inSourceOrder($type->getRepresentations()) as $representation) {
            $default = $representation->getDefaultValue();
            $child = $node->addRepresentation($representation->getName(), $representation->getNativeType(),
                is_null($default) ? null : $this->literal($default),
                match ($representation->getNativeKind()) {
                    NativeKind::Aliased => "aliased",
                    NativeKind::Reference => "reference",
                    default => "",
                },
                $representation->getRequiredUrls());
            $this->decorate($child, $representation);
        }
    }

    private function writeEnum(Node $package, EEnumType $type): void
    {
        $node = $package->addEnum($type->getName());
        $this->decorate($node, $type);
        foreach ($this->inSourceOrder($type->getLiterals()) as $literal) {
            $label = $literal->getLabel();
            $child = $node->addEnumLiteral($literal->getName(), $label === $literal->getName() ? "" : $label,
                $literal->getValue() ?: null);
            $this->decorate($child, $literal);
        }
    }

    /**
     * Type of an element as it is written: `Alias::Name`, or `Name` for the types of the package and the ones of
     * the implicit imports that the package does not hide with a type of the same name
     */
    private function type(ETypeReference $type): string
    {
        $alias = $type->getPackageAlias();
        if ($alias === "" || $alias === $this->packageName || (in_array($alias, $this->implicitAliases, true)
                && !in_array($type->getName(), $this->localTypes, true))) {
            return $type->getName();
        }
        return "{$alias}::{$type->getName()}";
    }

    /**
     * Cardinality of an element: "" (single), `?`, `[]`, `[1..5]`, `{}` or `{ key }`
     */
    private function cardinality(ElementCardinality $cardinality): string
    {
        return match (true) {
            $cardinality instanceof SingleCardinality => $cardinality->isRequired() ? "" : CdmlValue::optional(),
            $cardinality instanceof ArrayCardinality => CdmlValue::array(
                $cardinality->getMin() > 0 ? $cardinality->getMin() : null,
                $cardinality->getMax() > 0 ? $cardinality->getMax() : null),
            $cardinality instanceof MapCardinality => CdmlValue::map($cardinality->getUsedIndex()),
        };
    }

    private function literal(ELiteralValue $value): string
    {
        $text = $value->getLiteralValue();
        return match ($value->getLiteralKind()) {
            LiteralKind::String => CdmlValue::string($text),
            // The scanner reads 1.0 as the number 1: it has to be written as a decimal again
            LiteralKind::Decimal => preg_match('/^-?\d+$/', $text) ? "{$text}.0" : $text,
            default => $text,
        };
    }

    /**
     * Value of an attribute: literal, `@Type`, record or list
     */
    private function attributeValue(object $expression): string
    {
        return match (true) {
            $expression instanceof ELiteralValue => $this->literal($expression),
            $expression instanceof ETypeExpressionValue => CdmlValue::type($this->type($expression->getType())),
            $expression instanceof ERecordValue => CdmlValue::record($this->attributeInits($expression)),
            $expression instanceof EAttributeListValue => CdmlValue::list(
                array_map($this->attributeValue(...), array_values($expression->getValues()))),
        };
    }

    /**
     * @return array<string, string> Attribute initializations: name => text of the value
     */
    private function attributeInits(object $owner): array
    {
        $inits = [];
        foreach ($owner->getAttributeInits() as $init) {
            $inits[$init->getName()] = $this->attributeValue($init->getExpression());
        }
        return $inits;
    }

    /**
     * Value of a reference: a class, an object or a list of objects
     */
    private function referenceValue(object $expression): string
    {
        return match (true) {
            $expression instanceof EClassValue => $this->type($expression->getType()),
            $expression instanceof EObjectValue => $this->object($expression),
            $expression instanceof EReferenceListValue => CdmlValue::objects(
                array_map($this->object(...), array_values($expression->getValues()))),
        };
    }

    private function object(EObjectValue $object): string
    {
        $references = [];
        foreach ($object->getReferenceInits() as $init) {
            $references[$init->getName()] = $this->referenceValue($init->getExpression());
        }
        return CdmlValue::object($this->type($object->getType()), $this->attributeInits($object), $references);
    }
}
