<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\PhpFastCode\Facades\CodeFactory;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Model\Visibility;
use Ssaezba\DataModel\Support\Std;

class PhpReference extends EReference implements CodeEntityInterface
{
    use PhpStructuralElementTrait;
    use PhpDeferredReferenceTrait;
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if (!$this->isDerived() && !$this->isRefinement()) {
            $this->generateMember();
            if ($this->isDeferred()) {
                $this->generateDeferredMembers();
            }
        }
        if ($this->getVisibility() != Visibility::Internal) {
            $this->generateAccessMethods();
            if ($this->isDeferred()) {
                $this->generateDeferredAccessMethods();
            }
        }
    }

    private function generateGetterCode(): void
    {
        $operation = "get";
        $methodCode = $this->createAccessMethod($operation);

        // Return type
        $this->setReturnType($this->getCardinality(), $methodCode);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());
            $refinedClass = PhpHelper::getClassName($this->getTypeClass());
            $methodCode->addSentence("\${$memberName} = \$this->{$memberMethod}()");
            $methodCode->addSentence("return (\${$memberName} instanceof {$refinedClass}) ? \${$memberName} : null");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\${$memberName} = null");
            $methodCode->addEmptyLine();
            $methodCode->addSentence("return \${$memberName}");
        } elseif ($this->isDeferred()) {
            // Resolves the identifiers of the objects
            if ($this->isSingleCardinality()) {
                $this->generateDeferredSingleGetter($methodCode);
            } else {
                $this->generateDeferredCollectionGetter($methodCode);
            }
        } else {
            // Actual getter
            $methodCode->addSentence("return \$this->{$memberName}");
        }
    }

    private function generateSetterCode(): void
    {
        $operation = "set";
        $methodCode = $this->createAccessMethod($operation);

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getTypeClass();

        // Parameter
        $paramName = lcfirst($this->getName());
        /** @var CodeClassifierInterface $referenceType */
        $paramType = $referenceType->getTypeString($referenceCardinality, TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $paramType);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());
            $methodCode->addSentence("\$this->{$memberMethod}(\$$paramName)");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\$this->{$memberName} = null");
        } else {
            // Actual code
            if ($this->isDeferred()) {
                $this->generateDeferredSetterPrefix($methodCode, $paramName);
            }
            $methodCode->addSentence("\$this->{$memberName} = \$$paramName");
            switch ($this->getRelationKind()) {
                case ReferenceRelationship::Containment:
                    if ($this->linksEContainer()) {
                        $methodName = "set" . ucfirst(Std::EContainer);
                        $methodCode->addSentence("\$this->{$memberName}->{$methodName}(\$this)");
                    }
                case ReferenceRelationship::Owner:
                    if (!empty($target = $this->getTarget())) {
                        $counterpart = $referenceType->findReference($target);
                        $memberMethod = PhpHelper::getMethodName("set", $counterpart);
                        $methodCode->addSentence("\$this->{$memberName}->{$memberMethod}(\$this)");
                    }
            }
        }
    }

    private function generateUnsetCode(): void
    {
        $operation = "unset";
        $methodCode = $this->createAccessMethod($operation);

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getTypeClass();

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());
            $methodCode->addSentence("\$this->{$memberMethod}()");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\$this->{$memberName} = null");
        } else {
            // Remove previous links on bidirectional relationships
            $nestedCode = CodeFactory::createTextBlock();
            $unsetPending = false;
            $previousName = "_element";
            switch ($this->getRelationKind()) {
                case ReferenceRelationship::Containment:
                    if ($this->linksEContainer()) {
                        $unsetPending = true;
                        $nestedCode->addSentence("\${$previousName}->unsetEContainer()");
                    }
                case ReferenceRelationship::Owner:
                    if (!empty($target = $this->getTarget())) {
                        $unsetPending = true;
                        $counterpart = $referenceType->findReference($target);
                        $memberMethod = PhpHelper::getMethodName("unset", $counterpart);
                        $nestedCode->addSentence("\${$previousName}->{$memberMethod}()");
                    }
            }

            if ($unsetPending) {
                if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
                    $methodCode->addSentence("\${$previousName} = \$this->{$memberName}");
                    $ifCode = $methodCode->addIf("!is_null(\${$previousName})");
                    $ifCode->appendContents($nestedCode);
                } else {
                    $forCode = $methodCode->addForEach("\$this->{$memberName}", "\${$previousName}");
                    $forCode->appendContents($nestedCode);
                }
            }

            // Actual code
            // $defaultValue = $this->getInitValue()?->getValue() ?? $referenceType->getDefaultValue($this->getCardinality());

            $defaultValue = $referenceType->getDefaultValue($referenceCardinality);
            $methodCode->addSentence("\$this->{$memberName} = $defaultValue");
            if ($this->isDeferred()) {
                $this->generateDeferredUnset($methodCode);
            }
        }
    }
    private function generateFindCode(): void
    {
        $operation = "find";
        $methodCode = $this->createAccessMethod($operation);

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getType()->getClassifier();

        // Return type
        $this->setReturnType(SingleCardinality::createOptional(), $methodCode);

        // Parameter
        /** @var MapCardinality $referenceCardinality */
        // $paramName = lcfirst($referenceType->getName()) . ucfirst($referenceCardinality->getUsedIndex());
        $paramName = "_key";
        $methodCode->addParameter($paramName, "string");

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());
            $refinedClass = PhpHelper::getClassName($this->getTypeClass());
            $methodCode->addSentence("\${$memberName} = \$this->{$memberMethod}(\$$paramName)");
            $methodCode->addSentence("return (\${$memberName} instanceof {$refinedClass}) ? \${$memberName} : null");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\${$memberName} = null");
            $methodCode->addEmptyLine();
            $methodCode->addSentence("return \${$memberName}");
        } else {
            // Actual code
            if ($this->isDeferred()) {
                $this->generateDeferredFind($methodCode, $paramName);
                return;
            }
            $ifCode = $methodCode->addIf("array_key_exists(\$$paramName, \$this->{$memberName})");
            $ifCode->addSentence("return \$this->{$memberName}[\$$paramName]");
            $ifCode->at("else")->addSentence("return null");
        }
    }
    private function generateAddCode(): void
    {
        $operation = "add";
        $methodCode = $this->createAccessMethod($operation);

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getTypeClass();

        // Parameters

        // New element
        $paramName = lcfirst($this->getType()->getName());

        $inputType = $referenceType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $inputType);

        // Key parameter
        if ($referenceCardinality instanceof MapCardinality) {
            $keyName = "_key";
            if (!empty($referenceCardinality->getUsedIndex())) {
                $methodCode->addParameter($keyName, "string", "", true);
            } else {
                $methodCode->addParameter($keyName, "string");
            }
        }

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $baseClass = PhpHelper::getClassName($this->findRefinedReference()->getTypeClass());
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());

            $ifCode = $methodCode->addIf("\$$paramName instanceof {$baseClass}");
            if ($referenceCardinality->getKind() == CardinalityKind::Map) {
                $ifCode->addSentence("\$this->{$memberMethod}(\$$paramName, \$$keyName)");
            } else {
                $ifCode->addSentence("\$this->{$memberMethod}(\$$paramName)");
            }
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addEmptyLine();
        } else {
            // Actual code
            if ($this->isDeferred()) {
                $this->generateDeferredCollectionPrefix($methodCode);
            }
            if ($referenceCardinality instanceof MapCardinality) {
                if (!empty($referenceCardinality->getUsedIndex())) {
                    $indexKey = $this->getIndexKeyExpression("\$$paramName");
                    $methodCode->addSentence("\${$keyName} = (\$$keyName === '') ? {$indexKey} : \$$keyName");
                }
                if ($this->isDeferred()) {
                    $this->generateDeferredAdd($methodCode, $paramName, $keyName);
                } else {
                    $methodCode->addSentence("\$this->{$memberName}[\$$keyName] = \$$paramName");
                }
            } elseif ($this->isDeferred()) {
                $this->generateDeferredAdd($methodCode, $paramName, null);
            } else {
                $methodCode->addSentence("\$this->{$memberName}[] = \$$paramName");
            }

            // Default container and target links
            switch ($this->getRelationKind()) {
                case ReferenceRelationship::Containment:
                    if ($this->linksEContainer()) {
                        $methodCode->addSentence("\${$paramName}->setEContainer(\$this)");
                    }
                case ReferenceRelationship::Owner:
                    if (!empty($target = $this->getTarget())) {
                        $counterpart = $referenceType->findReference($target);
                        $memberMethod = PhpHelper::getMethodName("set", $counterpart);
                        $methodCode->addSentence("\${$paramName}->{$memberMethod}(\$this)");
                    }
            }

        }
    }


    private function generateRemoveCode(): void
    {
        $methodCode = $this->createAccessMethod("remove");
        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getType()->getClassifier();
        $memberName = PhpHelper::getMemberName($this);

        if ($referenceCardinality->getKind() == CardinalityKind::Map) {
            // Map: remove by key
            $methodCode->addParameter("_key", "string");

            if ($this->isRefinement()) {
                $memberMethod = PhpHelper::getMethodName("remove", $this->findRefinedReference());
                $methodCode->addSentence("\$this->{$memberMethod}(\$_key)");
            } elseif ($this->isDerived()) {
                $methodCode->addCommentLine("// TODO");
            } elseif ($this->isDeferred()) {
                $this->generateDeferredRemoveByKey($methodCode);
            } else {
                $ifCode = $methodCode->addIf("array_key_exists(\$_key, \$this->{$memberName})");
                // Unlink target before removing
                $this->addTargetUnlinkCode($ifCode, "\$this->{$memberName}[\$_key]");
                $ifCode->addSentence("unset(\$this->{$memberName}[\$_key])");
            }
        } else {
            // Array: remove by element
            $paramName = lcfirst($this->getType()->getName());
            $inputType = $referenceType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
            $methodCode->addParameter($paramName, $inputType);

            if ($this->isRefinement()) {
                $memberMethod = PhpHelper::getMethodName("remove", $this->findRefinedReference());
                $methodCode->addSentence("\$this->{$memberMethod}(\${$paramName})");
            } elseif ($this->isDerived()) {
                $methodCode->addCommentLine("// TODO");
            } elseif ($this->isDeferred()) {
                $this->generateDeferredRemoveByElement($methodCode, $paramName);
            } else {
                $methodCode->addSentence("\$_key = array_search(\${$paramName}, \$this->{$memberName})");
                $ifCode = $methodCode->addIf("\$_key !== false");
                $this->addTargetUnlinkCode($ifCode, "\${$paramName}");
                $ifCode->addSentence("unset(\$this->{$memberName}[\$_key])");
            }
        }
    }

    private function generateDeleteCode(): void
    {
        $methodCode = $this->createAccessMethod("delete");
        $referenceType = $this->getType()->getClassifier();

        $paramName = lcfirst($this->getType()->getName());
        $inputType = $referenceType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $inputType);

        if ($this->isRefinement()) {
            $memberMethod = PhpHelper::getMethodName("delete", $this->findRefinedReference());
            $methodCode->addSentence("\$this->{$memberMethod}(\${$paramName})");
        } elseif ($this->isDerived()) {
            $methodCode->addCommentLine("// TODO");
        } else {
            $indexKey = $this->getIndexKeyExpression("\${$paramName}");
            $removeMethodName = PhpHelper::getMethodName("remove", $this);
            $methodCode->addSentence("\$this->{$removeMethodName}({$indexKey})");
        }
    }

    /**
     * Adds target unlink code for containment/owner relationships
     */
    private function addTargetUnlinkCode($code, string $elementExpr, bool $guard = false): void
    {
        if ($guard && $this->getRelationKind() == ReferenceRelationship::Owner && !empty($this->getTarget())) {
            // The element may not be in the member (volatile references)
            $code = $code->addIf("isset({$elementExpr})");
        }
        $referenceType = $this->getType()->getClassifier();

        switch ($this->getRelationKind()) {
            case ReferenceRelationship::Containment:
                if ($this->linksEContainer()) {
                    $code->addSentence("{$elementExpr}->unsetEContainer()");
                }
            case ReferenceRelationship::Owner:
                if (!empty($target = $this->getTarget())) {
                    $counterpart = $referenceType->findReference($target);
                    $memberMethod = PhpHelper::getMethodName("unset", $counterpart);
                    $code->addSentence("{$elementExpr}->{$memberMethod}()");
                }
        }
    }


    /**
     * A containment reference sets the eContainer of the contained objects when both, the
     * contained class and the containing class, are serializable (i.e. they extend EClass).
     * A transient class can contain serializable objects (e.g. received from the network),
     * but it is not an EClass, so it cannot be their eContainer.
     */
    private function linksEContainer(): bool
    {
        return $this->getType()->getClassifier()->isSerializable() && $this->getContainer()->isSerializable();
    }
}
