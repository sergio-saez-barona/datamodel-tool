<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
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
     * Containment references own the referenced objects (shared_ptr). The rest of references (owner,
     * normal) do not own them: they are weak_ptr, so there are no ownership cycles
     */
    public function isOwning(): bool
    {
        return $this->getRelationKind() == ReferenceRelationship::Containment;
    }

    /**
     * A transient class can contain serializable objects, but it is not an EClass: it cannot be their eContainer
     */
    private function linksEContainer(): bool
    {
        return $this->getType()->getClassifier()->isSerializable() && $this->getContainer()->isSerializable();
    }

    private function getTypePtr(): string
    {
        return CppHelper::getPtrType($this->getType()->getName());
    }

    private function getWeakType(): string
    {
        return "std::weak_ptr<" . CppHelper::getClassName($this->getTypeClass()) . ">";
    }

    /**
     * Type of the member
     */
    public function getMemberTypeString(): string
    {
        $elementType = $this->isOwning() ? $this->getTypePtr() : $this->getWeakType();
        return match ($this->getCardinality()->getKind()) {
            CardinalityKind::Single => $elementType,
            CardinalityKind::Map => "std::map<std::string,{$elementType}>",
            default => "std::vector<{$elementType}>",
        };
    }

    /**
     * Type returned by the getter of collections: a reference to the member if it is owning, a copy
     * with the objects that are still alive otherwise
     */
    private function getCollectionReturnType(): string
    {
        $ptrType = $this->getTypePtr();
        $collection = ($this->getCardinality()->getKind() == CardinalityKind::Map)
            ? "std::map<std::string,{$ptrType}>" : "std::vector<{$ptrType}>";
        return $this->isOwning() ? "const {$collection} &" : $collection;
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

    /**
     * Statements run on the referenced object when it is linked or unlinked (the object is the expression
     * given): the counterpart of the relationship and the eContainer
     *
     * @return string[]
     */
    private function getLinkSentences(string $operation, string $object): array
    {
        $argument = ($operation == "set") ? "getSharedThis()" : "";
        $sentences = [];
        if ($this->getRelationKind() == ReferenceRelationship::Containment && $this->linksEContainer()) {
            $sentences[] = "{$object}->{$operation}EContainer({$argument})";
        }
        $targetMethod = $this->getTargetMethodName($operation);
        if ($targetMethod) {
            $sentences[] = "{$object}->{$targetMethod}({$argument})";
        }
        return $sentences;
    }

    private function generateGetterCode(): void
    {
        $cardinality = $this->getCardinality();
        $ptrType = $this->getTypePtr();
        $memberName = CppHelper::getMemberName($this);
        [$decl, $impl] = $this->createAccessMethod("get");
        if ($cardinality->getKind() == CardinalityKind::Single) {
            $returnType = $ptrType;
        } else {
            $returnType = $this->getCollectionReturnType();
        }
        $decl->setReturn($returnType)->setSuffix("const");
        $impl->setReturn($returnType)->setSuffix("const");
        if ($this->isRefinement()) {
            $refinedMethod = CppHelper::getMethodName("get", $this->findRefinedReference());
            $refinedClass = CppHelper::getClassName($this->getTypeClass());
            $impl->addSentence("return std::dynamic_pointer_cast<{$refinedClass}>({$refinedMethod}())");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("return {}");
        } elseif ($this->isOwning()) {
            $impl->addSentence("return {$memberName}");
        } elseif ($cardinality->getKind() == CardinalityKind::Single) {
            $impl->addSentence("return {$memberName}.lock()");
        } elseif ($cardinality->getKind() == CardinalityKind::Map) {
            $impl->addSentence("std::map<std::string,{$ptrType}> result");
            $impl->addSentence("for (const auto & entry : {$memberName}) if (auto object = entry.second.lock()) result[entry.first] = object");
            $impl->addSentence("return result");
        } else {
            $impl->addSentence("std::vector<{$ptrType}> result");
            $impl->addSentence("for (const auto & weak : {$memberName}) if (auto object = weak.lock()) result.push_back(object)");
            $impl->addSentence("return result");
        }
    }

    private function generateSetterCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = $this->getTypePtr();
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
            $sentences = $this->getLinkSentences("set", $paramName);
            if (!empty($sentences)) {
                $if = $impl->addIf($paramName);
                foreach ($sentences as $sentence) {
                    $if->addSentence($sentence);
                }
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
            $sentences = $this->getLinkSentences("unset", "object");
            $single = $this->getCardinality()->getKind() == CardinalityKind::Single;
            $map = $this->getCardinality()->getKind() == CardinalityKind::Map;
            if (!empty($sentences)) {
                if ($single) {
                    $expression = $this->isOwning() ? $memberName : "{$memberName}.lock()";
                    $if = $impl->addIf("auto object = {$expression}");
                    foreach ($sentences as $sentence) {
                        $if->addSentence($sentence);
                    }
                } else {
                    $element = $map ? "entry.second" : "element";
                    $object = $this->isOwning() ? $element : "{$element}.lock()";
                    $for = $impl->addForEach($map ? "entry" : "element", "auto &", $memberName);
                    $if = $for->addIf("auto object = {$object}");
                    foreach ($sentences as $sentence) {
                        $if->addSentence($sentence);
                    }
                }
            }
            if ($single) {
                $impl->addSentence("{$memberName}.reset()");
            } else {
                $impl->addSentence("{$memberName}.clear()");
            }
        }
    }

    private function generateFindCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = $this->getTypePtr();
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
            $value = $this->isOwning() ? "it->second" : "it->second.lock()";
            $impl->addSentence("return (it != {$memberName}.end()) ? {$value} : {$ptrType}()");
        }
    }

    private function generateAddCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = $this->getTypePtr();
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
            foreach ($this->getLinkSentences("set", $paramName) as $sentence) {
                $impl->addSentence($sentence);
            }
        }
    }

    private function generateRemoveCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = $this->getTypePtr();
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
                $sentences = $this->getLinkSentences("unset", "object");
                if (!empty($sentences)) {
                    $object = $this->isOwning() ? "it->second" : "it->second.lock()";
                    $impl->addSentence("auto it = {$memberName}.find(key)");
                    $if = $impl->addIf("it != {$memberName}.end()");
                    $inner = $if->addIf("auto object = {$object}");
                    foreach ($sentences as $sentence) {
                        $inner->addSentence($sentence);
                    }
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
                foreach ($this->getLinkSentences("unset", $paramName) as $sentence) {
                    $impl->addSentence($sentence);
                }
                if ($this->isOwning()) {
                    $impl->addSentence("std::erase({$memberName}, {$paramName})");
                } else {
                    $impl->addSentence("std::erase_if({$memberName}, [&]({$this->getWeakType()} & weak) { return weak.lock() == {$paramName}; })");
                }
            }
        }
    }

    private function generateDeleteCode(): void
    {
        $ptrType = $this->getTypePtr();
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
