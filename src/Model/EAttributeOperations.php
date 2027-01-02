<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Code\RdfNames;
use Ssaezba\DataModel\Input\CdmlParser;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\AppSupport\Support\Facades\Log;

trait EAttributeOperations
{

    /* Operations */

    /**
     * @return EReference|null
     */
    public function findAliasedReference(): ?EReference
    {
        return $this->getContainerClass()->findReference($this->getAliasMember());
    }

    /**
     * @param EReference|null $aliasedReference
     * @return EAttribute|null
     */
    public function findAliasedAttribute(?EReference $aliasedReference): ?EAttribute
    {
        return $aliasedReference->getTypeClass()->findAttribute($this->getAliasField());
    }

    public function generateText(): string
    {
        $text = $this->getName() . " : " . $this->getType()->getName();

        // Cardinality
        $cardinality = $this->getCardinality();
        if ($cardinality instanceof SingleCardinality) {
            if (!$cardinality->isRequired()) $text .= " ?";
        } elseif ($cardinality instanceof ArrayCardinality) {
            $text .= " []";
        } elseif ($cardinality instanceof MapCardinality) {
            $index = $cardinality->getUsedIndex();
            $text .= empty($index) ? " {}" : " { {$index} }";
        }

        // Inline init value
        if (!is_null($this->getInitValue())) {
            $text .= " = " . $this->getInitValue()->generateText();
        }

        // Alias
        if ($this->isAlias()) {
            $text .= " alias " . $this->getAliasMember() . "." . $this->getAliasField();
        }

        // Flags
        $flags = [];
        if ($this->getVisibility() != Visibility::Public) {
            $flags[] = Visibility::toString($this->getVisibility());
        }
        if ($this->isTransient()) $flags[] = "transient";
        if ($this->isDerived()) $flags[] = "derived";
        if ($this->getPermissionKind() == Permission::ReadOnly) $flags[] = "readonly";
        if ($this->getPermissionKind() == Permission::WriteOnly) $flags[] = "writeonly";

        if (!empty($flags)) {
            $text .= " is " . implode(" ", $flags);
        }

        return $text;
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        $attributeType = $this->getType()->getClassifier();

        /* Check valid classifiers for an attribute */
        if (!in_array($attributeType->getKind(),
            [ClassifierKind::RecordType, ClassifierKind::EnumType, ClassifierKind::BasicType])) {
            $actualKindName = ClassifierKind::toString($attributeType->getKind());
            CdmlParser::error($this->getType(),
                "Unexpected type '{$this->getType()->getLocalName()}' ({$actualKindName}). " .
                "Kind '$actualKindName' is not valid for an attribute");
        }

        /* Check that the name is not used by a reference of the class (the attributes are checked before the
           references) or by an inherited attribute or reference (references check that against the parent class) */
        $owner = $this->getContainer();
        if ($owner instanceof EClassType) {
            if ($owner->findInReferences($this->getName())) {
                CdmlParser::error($this, "Attribute '{$this->getName()}' has the same name as a reference of class '{$owner->getName()}'");
            }
            if (!is_null($parentClass = $owner->getParentClass())) {
                if ($parentClass->findAttribute($this->getName())) {
                    CdmlParser::error($this, "Attribute '{$this->getName()}' is trying to overwrite an inherited attribute");
                }
                if ($parentClass->findReference($this->getName())) {
                    CdmlParser::error($this, "Attribute '{$this->getName()}' is trying to overwrite an inherited reference");
                }
            }
        }
        /* Check aliased attribute */
        if ($this->isAlias()) {
            $container = $this->getContainer();
            if ($container instanceof EClassType) {
                $reference = $container->findReference($this->getAliasMember());
                if (is_null($reference)) {
                    CdmlParser::error($this,
                        "Reference '{$this->getAliasMember()}' not found in '{$container->getName()}'");
                }
                $referenceType = $reference->getTypeClass();

                $aliasedField = $referenceType->findAttribute($this->getAliasField());
                if (is_null($aliasedField)) {
                    CdmlParser::error($this,
                        "Reference '{$this->getAliasMember()}' has no field '{$this->getAliasField()}'");
                }
                if ($attributeType->getFullName() !== $aliasedField->getType()->getClassifier()->getFullName()) {
                    CdmlParser::error($this,
                        "Aliased attribute '{$this->getAliasMember()}.{$this->getAliasField()}' has an incompatible type '{$aliasedField->getType()->getLocalName()}'");
                }
                if ($aliasedField->getCardinality()->getKind() != CardinalityKind::Single) {
                    CdmlParser::error($this,
                        "Aliased attribute '{$this->getAliasMember()}.{$this->getAliasField()}' requires a single cardinality"
                    );
                }
            } else {
                CdmlParser::error($this, "Attribute alias are only allowed in class types");
            }
        }

        /* Check map cardinality index */
        $cardinality = $this->getCardinality();

        if ($cardinality instanceof MapCardinality && !empty($usedIndex = $cardinality->getUsedIndex())) {
            switch ($attributeType->getKind()) {
                case ClassifierKind::RecordType:
                    /** @var ERecordType $attributeType */
                    $attribute = $attributeType->findInAttributes($usedIndex);
                    break;
                case ClassifierKind::ClassType:
                    /** @var EClassType $attributeType */
                    $attribute = $attributeType->findAttribute($usedIndex);
                    break;
                default:
                    CdmlParser::error($cardinality,
                        "Map index '$usedIndex' not supported in '{$this->getType()->getLocalName()}'");
            }

            if (is_null($attribute)) {
                CdmlParser::error($cardinality,
                    "Map index '{$usedIndex}' not found in '{$this->getType()->getLocalName()}'");
            } elseif ($attribute->getType()->getLocalName() !== Std::EString
                    && $attribute->getType()->getClassifier()->getKind() != ClassifierKind::EnumType) {
                    // Map indexes are strings or enumerations (converted to their identifiers)
                CdmlParser::error($cardinality,
                    "Map index '{$usedIndex}' has an incorrect type ({$attribute->getType()->getLocalName()} is not " . Std::EString . " nor an enumeration)");
            }
        }

        /* Check init value, if any */
        if (!is_null($this->getInitValue())) {
            // During attributeInits semanticCheck it is already checked if there are no default values
            // for initialised attributes
            $this->getInitValue()->getExpression()->semanticCheck($this->getType()->getClassifier());
        }
    }

    // isKey () : EBoolean
    public function isKey(): bool
    {
        // The only place that reads the annotation: a key that is a keyword of the grammar changes only this method
        return $this->findAnnotationValue(RdfNames::CdmlAlias, 'key') === 'true';
    }
}

