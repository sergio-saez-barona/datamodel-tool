<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Code\AccessorNames;
use Ssaezba\DataModel\Input\CdmlParser;
use Ssaezba\DataModel\Support\Std;

trait EClassTypeOperations
{
    /* Operations */

    /**
     * Operation isSerializable
     * @return bool
     */
    public function isSerializable(): bool
    {
        $parentClass = $this->getParentClass();
        if (is_null($parentClass) || $this->isTransient()) {
            return false;
        }

        return $parentClass->getName() == Std::ENameClass || $parentClass->isSerializable();
    }

    /**
     * Operation getParentClass
     * @return EClassType|null
     */
    function getParentClass(): ?EClassType
    {
        return $this->getSuperType()?->getClassifier();
    }

    /**
     * Operation instanceOf
     * @param EClassType $parent
     * @return bool
     */
    function instanceOf(EClassType $parent): bool
    {
        if ($this->getFullName() == $parent->getFullName()) return true;

        return $this->getParentClass()?->instanceOf($parent) ?? false;
    }

    // getUsedTypes () -> ETypeReference {fullName}
    public function getUsedTypes(): array
    {
        $usedTypes = [];

        // Super type
        if ($this->getSuperType()) {
            $usedTypes[$this->getSuperType()->getFullName()] = $this->getSuperType();
        }

        // Interfaces
        foreach ($this->getInterfaces() as $interface) {
            $usedTypes[$interface->getFullName()] = $interface;
        }

        // Attribute types
        foreach ($this->getAttributes() as $attribute) {
            $usedTypes[$attribute->getType()->getFullName()] = $attribute->getType();
        }

        // Reference types
        foreach ($this->getReferences() as $reference) {
            $usedTypes[$reference->getType()->getFullName()] = $reference->getType();
        }

        // Operation return types and parameter types
        foreach ($this->getOperations() as $operation) {
            if ($operation->getType()) {
                $usedTypes[$operation->getType()->getFullName()] = $operation->getType();
            }
            foreach ($operation->getParameters() as $parameter) {
                $usedTypes[$parameter->getType()->getFullName()] = $parameter->getType();
            }
        }

        return $usedTypes;
    }

    /**
     * Operation findAttribute
     * @param string $name
     * @return EAttribute|null
     */
    function findAttribute(string $name): ?EAttribute
    {
        return $this->findInAttributes($name) ?? $this->getParentClass()?->findAttribute($name);
    }


    /**
     * Operation findReference
     * @param string $name
     * @return EReference|null
     */
    function findReference(string $name): ?EReference
    {
        return $this->findInReferences($name) ?? $this->getParentClass()?->findReference($name);
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        $this->getSuperType()?->checkClassifierKind(ClassifierKind::ClassType);

        // A transient class (e.g. declared in a transient package) cannot extend a serializable class (or EClass)
        $parentClass = $this->getParentClass();
        if ($this->isTransient() && !is_null($parentClass)
            && ($parentClass->getName() == Std::ENameClass || $parentClass->isSerializable())) {
            CdmlParser::error($this,
                "Transient class '{$this->getName()}' cannot extend the serializable class '{$parentClass->getName()}'");
        }

        foreach ($this->getInterfaces() as $interface) {
            $interface->checkClassifierKind(ClassifierKind::InterfaceType);
        }

        foreach ($this->getAttributes() as $attribute) {
            $attribute->semanticCheck();
        }

        foreach ($this->getReferences() as $reference) {
            $reference->semanticCheck();
        }

        foreach ($this->getOperations() as $operation) {
            $operation->semanticCheck();
        }

        // Operations that have the name of an accessor of a member (PHP, C++ and Ada)
        if (!empty($clashes = AccessorNames::clashes($this))) {
            CdmlParser::error($this, implode("; ", $clashes));
        }

        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->semanticCheck($this);
        }

        foreach ($this->getReferenceInits() as $referenceInit) {
            $referenceInit->semanticCheck($this);
        }
    }

    function generateText(bool $includeMembers): string
    {
        $text = "class " . $this->getName();

        if (!is_null($this->getSuperType()) && $this->getSuperType()->getLocalName() != Std::EClass) {
            $text .= " extends " . $this->getParentClass()->getName();
        }

        if (!empty($this->getInterfaces())) {
            $text .= " implements ";
            $text .= implode(", ", array_map(fn($interface) => $interface->getName(), $this->getInterfaces()));
        }

        $flags = [];
        if ($this->isTransient()) $flags[] = "transient";
        if ($this->isAbstract()) $flags[] = "abstract";
        if ($this->isFinal()) $flags[] = "final";
        if ($this->isSingleton()) $flags[] = "singleton";

        if (!empty($flags)) {
            $text .= " is " . implode(" ", $flags);
        }

        if ($includeMembers) {
            $text .= " {\n";

            foreach ($this->getAttributes() as $attribute) {
                $text .= "    " . $attribute->generateText() . ";\n";
            }

            foreach ($this->getReferences() as $reference) {
                $text .= "    " . $reference->generateText() . ";\n";
            }

            foreach ($this->getOperations() as $operation) {
                $text .= "    " . $operation->generateText(true) . ";\n";
            }

            foreach ($this->getAttributeInits() as $init) {
                $text .= "    " . $init->getName() . " = " . $init->getExpression()->generateText() . ";\n";
            }

            foreach ($this->getReferenceInits() as $init) {
                $text .= "    " . $init->getName() . " <- " . $init->getExpression()->generateText() . ";\n";
            }

            $text .= "}";
        }

        return $text;
    }

    // findKeyAttribute () -> EAttribute ?
    public function findKeyAttribute(): ?EAttribute
    {
        foreach ($this->getAttributes() as $attribute) {
            if ($attribute->isKey()) {
                return $attribute;
            }
        }
        return $this->getParentClass()?->findKeyAttribute();
    }
}

