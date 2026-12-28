<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Dependencies;

use Ssaezba\DataModel\Model\ClassifierKind;
use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ETypeReference;

/**
 * Dependencies of a type classified by use (see DependencyUse).
 *
 * It is computed once per type and shared by the C++ and Ada generators. The model operation
 * getUsedTypes() (flat list, used by PHP) is not replaced.
 */
class TypeDependencies
{
    /** @var array<string, array{classifier: EClassifier, uses: int}> */
    private array $entries = [];

    private function __construct(private readonly EClassifier $owner)
    {
    }

    public static function for(EClassifier $classifier): TypeDependencies
    {
        $dependencies = new TypeDependencies($classifier);
        if ($classifier instanceof EClassType) {
            $dependencies->collectClass($classifier);
        } elseif ($classifier instanceof ERecordType) {
            $dependencies->collectMembers($classifier->getAttributes(), [], $classifier->getOperations());
        } elseif ($classifier instanceof EInterfaceType) {
            if ($classifier->getSuperType()) {
                $dependencies->add($classifier->getSuperType(), DependencyUse::Parent);
            }
            $dependencies->collectMembers([], [], $classifier->getOperations());
        }
        return $dependencies;
    }

    /**
     * Dependencies in a stable order: list of ['classifier' => EClassifier, 'uses' => int]
     */
    public function getUses(): array
    {
        return array_values($this->entries);
    }

    /**
     * Classifiers having any of the uses (bit mask of DependencyUse values)
     *
     * @return EClassifier[]
     */
    public function getClassifiers(int $uses): array
    {
        $result = [];
        foreach ($this->entries as $entry) {
            if ($entry['uses'] & $uses) {
                $result[] = $entry['classifier'];
            }
        }
        return $result;
    }

    public function getUsesOf(EClassifier $classifier): int
    {
        return $this->entries[$classifier->getFullName()]['uses'] ?? 0;
    }

    private function collectClass(EClassType $class): void
    {
        if ($class->getSuperType()) {
            $this->add($class->getSuperType(), DependencyUse::Parent);
        }
        foreach ($class->getInterfaces() as $interface) {
            $this->add($interface, DependencyUse::Parent);
        }
        $this->collectMembers($class->getAttributes(), $class->getReferences(), $class->getOperations());
    }

    private function collectMembers(array $attributes, array $references, array $operations): void
    {
        foreach ($attributes as $attribute) {
            $this->add($attribute->getType(), $this->byUse($attribute->getType()));
        }
        foreach ($references as $reference) {
            // The accessors call methods of the referenced class: it is also used in the implementation
            $this->add($reference->getType(), DependencyUse::Reference | DependencyUse::Implementation);
        }
        foreach ($operations as $operation) {
            if ($operation->getType()) {
                $this->add($operation->getType(), DependencyUse::Signature | $this->byUse($operation->getType()));
            }
            foreach ($operation->getParameters() as $parameter) {
                $this->add($parameter->getType(), DependencyUse::Signature | $this->byUse($parameter->getType()));
            }
        }
    }

    /**
     * Classes and interfaces are used through pointers, the rest of types by value
     */
    private function byUse(ETypeReference $type): int
    {
        $kind = $type->getClassifier()->getKind();
        return ($kind == ClassifierKind::ClassType || $kind == ClassifierKind::InterfaceType)
            ? DependencyUse::Reference | DependencyUse::Implementation
            : DependencyUse::Value;
    }

    private function add(ETypeReference $type, int $uses): void
    {
        $classifier = $type->getClassifier();
        if ($classifier->getFullName() === $this->owner->getFullName()) {
            return;
        }
        $key = $classifier->getFullName();
        if (isset($this->entries[$key])) {
            $this->entries[$key]['uses'] |= $uses;
        } else {
            $this->entries[$key] = ['classifier' => $classifier, 'uses' => $uses];
        }
    }
}
