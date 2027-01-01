<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Input\CdmlParser;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\AppSupport\Support\Facades\Log;

trait EReferenceOperations
{
    /**
     * It returns the reference #typeClass_
     * @return EClassType|null
     */
    function getTypeClass(): ?EClassType
    {
        $typeClass = $this->getType()->getClassifier();

        return ($typeClass instanceof EClassType) ? $typeClass : null;
    }

    /* Operations */

    /**
     * @return EReference|null
     */
    public function findRefinedReference(): ?EReference
    {
        return $this->getContainerClass()->findReference($this->getRefinedReference());
    }

    public function generateText(): string
    {
        $text = $this->getName() . " ";

        // Relation kind
        switch ($this->getRelationKind()) {
            case ReferenceRelationship::Containment:
                $text .= "=> ";
                break;
            case ReferenceRelationship::Owner:
                $text .= "->> ";
                break;
            default:
                $text .= "-> ";
        }

        // Target
        if (!empty($this->getTarget())) {
            $text .= $this->getTarget() . " : ";
        }

        // Type
        $text .= $this->getType()->getName();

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
            $text .= " " . $this->getInitValue()->generateText();
        }

        // Refinement
        if ($this->isRefinement()) {
            $text .= " refines " . $this->getRefinedReference();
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
        if ($this->getResolutionKind() == ReferenceResolution::Volatile) $flags[] = "volatile";
        if ($this->getResolutionKind() == ReferenceResolution::Lazy) $flags[] = "lazy";
        if ($this->getResolutionKind() == ReferenceResolution::Remote) $flags[] = "remote";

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
        $this->getType()->checkClassifierKind(ClassifierKind::ClassType);

        $container = $this->getContainerClass();
        $referenceType = $this->getTypeClass();

        /* Check reference or attribute overwriting */
        if (!is_null($parentClass = $container->getParentClass())) {
            if ($parentClass->findAttribute($this->getName())) {
                CdmlParser::error($this, "Reference '{$this->getName()}' is trying to overwrite an inherited attribute");
            }
            if ($parentClass->findReference($this->getName())) {
                CdmlParser::error($this, "Reference '{$this->getName()}' is trying to overwrite an inherited reference");
            }
        }

        /* Check refined reference */
        if ($this->isRefinement()) {
            $reference = $container->findReference($this->getRefinedReference());
            if (is_null($reference)) {
                CdmlParser::error($this,
                    "Reference '{$this->getRefinedReference()}' not found in class '{$container->getName()}'");
            }
            if (!$referenceType->instanceOf($reference->getTypeClass())) {
                CdmlParser::error($this, "Refinement type '{$this->getType()->getLocalName()}' is not derived from '{$reference->getType()->getLocalName()}'");
            }
        }

        /* Check target coherency */
        if (!empty($target = $this->getTarget())) {
            $counterpart = $referenceType->findReference($target);
            if (is_null($counterpart)) {
                CdmlParser::error($this, "Reference '{$target}' not found in class '{$this->getType()->getLocalName()}'");
            }
            switch ($this->getRelationKind()) {
                case ReferenceRelationship::Normal:
                    /* Check if the other side has a containment or owner kind  */
                    if ($counterpart->getRelationKind() == ReferenceRelationship::Normal) {
                        CdmlParser::error($this,
                            "Target reference '{$target}' has an incorrect relationship (->).\n" .
                            "   Defined in " .
                            $counterpart->getLocationString(false));
                    }

                    /* Check target name on main relationship side */
                    if (empty($counterpart->getTarget())) {
                        CdmlParser::error($this,
                            "Target reference '{$target}' has no target in " .
                            $counterpart->getLocationString(false));
                    }

                    /* Check name coherence in bidirectional relationship */
                    if ($counterpart->getTarget() != $this->getName()) {
                        CdmlParser::error($this,
                            "Target reference '{$target}' has an incorrect target '{$counterpart->getTarget()}'." .
                            "\n   Reference '{$this->getName()}' is expected as target in " .
                            $counterpart->getLocationString(false));
                    }
                    break;
                case ReferenceRelationship::Containment:
                    /* Check name coherence in bidirectional relationship */
                    if (!empty($counterpart->getTarget()) && $counterpart->getTarget() != $this->getName()) {
                        CdmlParser::error($this,
                            "Target reference '{$target}' has an incorrect target '{$counterpart->getTarget()}'." .
                            "\n   Reference '{$this->getName()}' is expected as target in " .
                            $counterpart->getLocationString(false));
                    }

                    /* Check target class hierarchy */
                    if (!$this->getContainerClass()->instanceOf($counterpart->getTypeClass())) {
                        CdmlParser::error($this,
                            "Incorrect containment relationship '{$this->getName()} => {$this->getType()->getLocalName()}'.\n" .
                            "   Type '{$counterpart->getType()->getLocalName()}' is not an instance of '{$this->getType()->getLocalName()}' in " . $counterpart->getLocationString(false));
                    }

                    /* Check target cardinality */
                    if ($counterpart->getCardinality()->getKind() != CardinalityKind::Single) {
                        CdmlParser::error($this,
                            "Incorrect target cardinality in reference '{$this->getName()}'.\n".
                            "   Target reference '$target' defined in " . $counterpart->getLocationString(false));
                    }
                    break;
                case ReferenceRelationship::Owner:
                    /* Check name coherence in bidirectional relationship */
                    if (!empty($counterpart->getTarget()) && $counterpart->getTarget() != $this->getName()) {
                        CdmlParser::error($this,
                            "Target reference '{$target}' has an incorrect target '{$counterpart->getTarget()}'." .
                            "\n   Reference '{$this->getName()}' is expected as target in " .
                            $counterpart->getLocationString(false));
                    }

                    /* Check target class hierarchy */
                    if (!$this->getContainerClass()->instanceOf($counterpart->getTypeClass())) {
                        CdmlParser::error($this,
                            "Incorrect owner relationship '{$this->getName()} ->> {$this->getType()->getLocalName()}'.\n" .
                            "   Type '{$counterpart->getType()->getLocalName()}' is not an instance of '{$this->getType()->getLocalName()}' in " . $counterpart->getLocationString(false));
                    }

                    /* Check target cardinality */
                    if ($counterpart->getCardinality()->getKind() != CardinalityKind::Single) {
                        CdmlParser::error($this,
                            "Incorrect target cardinality in reference '{$this->getName()}'.\n".
                            "   Target reference '$target' defined in " . $counterpart->getLocationString(false));
                    }
                    break;
            }
        } elseif ($this->getRelationKind() == ReferenceRelationship::Owner) {
            CdmlParser::error($this,
                "Owner relationship '{$this->getName()} ->> {$this->getType()->getLocalName()}' requires a target reference");
        }

        /* Check resolution kind */
        $this->checkResolutionKind($container, $referenceType);
        /* Check map index */
        $cardinality = $this->getCardinality();

        if ($cardinality instanceof MapCardinality) {
            if (!empty($usedIndex = $cardinality->getUsedIndex())) {
                $attribute = $referenceType->findAttribute($usedIndex);
                if (is_null($attribute)) {
                    CdmlParser::error($cardinality,
                        "Map index '{$usedIndex}' not found in '{$this->getType()->getLocalName()}'");
                } elseif ($attribute->getType()->getLocalName() !== Std::EString
                    && $attribute->getType()->getClassifier()->getKind() != ClassifierKind::EnumType) {
                    // Map indexes are strings or enumerations (converted to their identifiers)
                    CdmlParser::error($cardinality,
                        "Map index '{$usedIndex}' has an incorrect type ({$attribute->getType()->getLocalName()} is not ". Std::EString ." nor an enumeration)");
                }
            } elseif ($referenceType->isSerializable()) {
                /* Default index for serializable classes */
                $cardinality->setUsedIndex(Std::EId);
            }
        }

        /* Check init value, if any */
        if (!is_null($this->getInitValue())) {
            $this->getInitValue()->getExpression()->semanticCheck($this->getType()->getClassifier());
        }

    }


    /**
     * A resolution kind (volatile, lazy, remote) is only valid for the references that are serialized by identifier
     */
    private function checkResolutionKind(EClassType $container, EClassType $referenceType): void
    {
        if ($this->getResolutionKind() == ReferenceResolution::Immediate) {
            return;
        }
        $kind = ReferenceResolution::toString($this->getResolutionKind());
        if ($this->getRelationKind() == ReferenceRelationship::Containment) {
            CdmlParser::error($this, "Resolution kind '{$kind}' is not valid for a containment reference");
        }
        if (!empty($this->getTarget()) && $this->getRelationKind() == ReferenceRelationship::Normal) {
            CdmlParser::error($this, "Resolution kind '{$kind}' is not valid for the inverse end of a bidirectional reference");
        }
        if ($this->isRefinement()) {
            CdmlParser::error($this, "A refinement uses the resolution kind of the refined reference");
        }
        if (!$referenceType->isSerializable() && $referenceType->getFullName() != Std::EClass) {
            CdmlParser::error($this, ($this->getResolutionKind() == ReferenceResolution::Remote)
                ? "Remote reference '{$this->getName()}' needs a serializable class"
                : "Reference '{$this->getName()}' with resolution kind '{$kind}' needs a serializable class");
        }
        if (!$container->isSerializable() && $container->getFullName() != Std::EClass) {
            CdmlParser::error($this, "Reference '{$this->getName()}' with resolution kind '{$kind}' needs a serializable container class");
        }
    }
}
