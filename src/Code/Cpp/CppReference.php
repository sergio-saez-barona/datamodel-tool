<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Model\Visibility;

class CppReference extends EReference implements CodeEntityInterface
{
    use CppStructuralElementTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if (!$this->isDerived() && !$this->isRefinement()) {
            $this->generateMember();
        }

        if ($this->getVisibility() != Visibility::Internal) {
            $this->generateAccessMethods();
        }
    }

    /**
     * Returns the counterpart set/unset method name if this reference has a target, null otherwise
     */
    private function getTargetMethodName(string $operation): ?string
    {
        $target = $this->getTarget();
        if (empty($target)) {
            return null;
        }

        $relation = $this->getRelationKind();
        if ($relation != ReferenceRelationship::Containment && $relation != ReferenceRelationship::Owner) {
            return null;
        }

        $counterpart = $this->getTypeClass()->findReference($target);
        return CppHelper::getMethodName($operation, $counterpart);
    }

    private function generateGetterCode(): void
    {
        $cardinality = $this->getCardinality();
        $ptrType = CppHelper::getPtrType($this->getType()->getName());

        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString($cardinality, TypeUsage::Return);

        [$decl, $impl] = $this->createAccessMethod("get");

        if ($cardinality->getKind() == CardinalityKind::Single) {
            $decl->setReturn($ptrType)->setSuffix("const");
            $impl->setReturn($ptrType)->setSuffix("const");
        } else {
            $decl->setReturn("const {$returnType} &")->setSuffix("const");
            $impl->setReturn("const {$returnType} &")->setSuffix("const");
        }

        if ($this->isRefinement()) {
            $refinedMethod = CppHelper::getMethodName("get", $this->findRefinedReference());
            $refinedClass = CppHelper::getClassName($this->getTypeClass());
            $impl->addSentence("return std::dynamic_pointer_cast<{$refinedClass}>({$refinedMethod}())");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("return nullptr");
        } else {
            $impl->addSentence("return " . CppHelper::getMemberName($this));
        }
    }

    private function generateSetterCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = CppHelper::getPtrType($this->getType()->getName());
        $paramName = "ref" . ucfirst($this->getName());

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->setReturn("void");
        $decl->addParameter($paramName, $ptrType);

        $impl->setReturn("void");
        $impl->addParameter($paramName, $ptrType);

        if ($this->isRefinement()) {
            $refinedMethod = CppHelper::getMethodName("set", $this->findRefinedReference());
            $impl->addSentence("{$refinedMethod}({$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $impl->addSentence("{$memberName} = {$paramName}");

            $targetSetMethod = $this->getTargetMethodName("set");
            if ($targetSetMethod) {
                $impl->addSentence("{$paramName}->{$targetSetMethod}(getSharedThis())");
            }
        }
    }

    private function generateUnsetCode(): void
    {
        $memberName = CppHelper::getMemberName($this);

        [$decl, $impl] = $this->createAccessMethod("unset");

        $decl->setReturn("void");
        $impl->setReturn("void");

        if ($this->isRefinement()) {
            $refinedMethod = CppHelper::getMethodName("unset", $this->findRefinedReference());
            $impl->addSentence("{$refinedMethod}()");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $targetUnsetMethod = $this->getTargetMethodName("unset");

            if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
                if ($targetUnsetMethod) {
                    $impl->addSentence("if ({$memberName}) {$memberName}->{$targetUnsetMethod}()");
                }
                $impl->addSentence("{$memberName} = nullptr");
            } else {
                if ($targetUnsetMethod) {
                    $impl->addSentence("for (auto & elem : {$memberName}) elem->{$targetUnsetMethod}()");
                }
                $impl->addSentence("{$memberName}.clear()");
            }
        }
    }

    private function generateFindCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = CppHelper::getPtrType($this->getType()->getName());

        [$decl, $impl] = $this->createAccessMethod("find");

        $decl->setReturn($ptrType)->setSuffix("const");
        $decl->addParameter("key", "const std::string &");

        $impl->setReturn($ptrType)->setSuffix("const");
        $impl->addParameter("key", "const std::string &");

        if ($this->isRefinement()) {
            $refinedMethod = CppHelper::getMethodName("find", $this->findRefinedReference());
            $refinedClass = CppHelper::getClassName($this->getTypeClass());
            $impl->addSentence("return std::dynamic_pointer_cast<{$refinedClass}>({$refinedMethod}(key))");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("return nullptr");
        } else {
            $impl->addSentence("auto it = {$memberName}.find(key)");
            $impl->addSentence("return (it != {$memberName}.end()) ? it->second : nullptr");
        }
    }

    private function generateAddCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = CppHelper::getPtrType($this->getType()->getName());
        $paramName = lcfirst($this->getType()->getName());
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("add");

        $decl->setReturn("void");
        $decl->addParameter($paramName, $ptrType);

        $impl->setReturn("void");
        $impl->addParameter($paramName, $ptrType);

        if ($this->isRefinement()) {
            $refinedMethod = CppHelper::getMethodName("add", $this->findRefinedReference());
            $impl->addSentence("{$refinedMethod}({$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            if ($cardinality instanceof MapCardinality) {
                $decl->addParameter("key", "std::string");
                $impl->addParameter("key", "std::string");

                $usedIndex = $cardinality->getUsedIndex();
                if (!empty($usedIndex)) {
                    $indexKey = $this->getIndexKeyExpression($paramName);
                    $impl->addSentence("auto k = key.empty() ? {$indexKey} : key");
                    $impl->addSentence("{$memberName}[k] = {$paramName}");
                } else {
                    $impl->addSentence("{$memberName}[key] = {$paramName}");
                }
            } else {
                $impl->addSentence("{$memberName}.push_back({$paramName})");
            }

            $targetSetMethod = $this->getTargetMethodName("set");
            if ($targetSetMethod) {
                $impl->addSentence("{$paramName}->{$targetSetMethod}(getSharedThis())");
            }
        }
    }

    private function generateRemoveCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = CppHelper::getPtrType($this->getType()->getName());
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("remove");

        if ($cardinality instanceof MapCardinality) {
            // Map: remove by key
            $decl->setReturn("void");
            $decl->addParameter("key", "const std::string &");

            $impl->setReturn("void");
            $impl->addParameter("key", "const std::string &");

            if ($this->isRefinement()) {
                $refinedMethod = CppHelper::getMethodName("remove", $this->findRefinedReference());
                $impl->addSentence("{$refinedMethod}(key)");
            } elseif ($this->isDerived()) {
                $impl->addCommentLine("TODO: To be implemented");
            } else {
                // Unlink target before removing
                $targetUnsetMethod = $this->getTargetMethodName("unset");
                if ($targetUnsetMethod) {
                    $impl->addSentence("auto it = {$memberName}.find(key)");
                    $impl->addSentence("if (it != {$memberName}.end()) it->second->{$targetUnsetMethod}()");
                }
                $impl->addSentence("{$memberName}.erase(key)");
            }
        } else {
            // Array: remove by element
            $paramName = lcfirst($this->getType()->getName());

            $decl->setReturn("void");
            $decl->addParameter($paramName, $ptrType);

            $impl->setReturn("void");
            $impl->addParameter($paramName, $ptrType);

            if ($this->isRefinement()) {
                $refinedMethod = CppHelper::getMethodName("remove", $this->findRefinedReference());
                $impl->addSentence("{$refinedMethod}({$paramName})");
            } elseif ($this->isDerived()) {
                $impl->addCommentLine("TODO: To be implemented");
            } else {
                $targetUnsetMethod = $this->getTargetMethodName("unset");
                if ($targetUnsetMethod) {
                    $impl->addSentence("{$paramName}->{$targetUnsetMethod}()");
                }
                $impl->addSentence("auto it = std::find({$memberName}.begin(), {$memberName}.end(), {$paramName})");
                $impl->addSentence("if (it != {$memberName}.end()) {$memberName}.erase(it)");
            }
        }
    }

    private function generateDeleteCode(): void
    {
        $ptrType = CppHelper::getPtrType($this->getType()->getName());
        $paramName = lcfirst($this->getType()->getName());

        [$decl, $impl] = $this->createAccessMethod("delete");

        $decl->setReturn("void");
        $decl->addParameter($paramName, $ptrType);

        $impl->setReturn("void");
        $impl->addParameter($paramName, $ptrType);

        if ($this->isRefinement()) {
            $refinedMethod = CppHelper::getMethodName("delete", $this->findRefinedReference());
            $impl->addSentence("{$refinedMethod}({$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $indexKey = $this->getIndexKeyExpression($paramName);
            $removeMethodName = CppHelper::getMethodName("remove", $this);
            $impl->addSentence("{$removeMethodName}({$indexKey})");
        }
    }
}
