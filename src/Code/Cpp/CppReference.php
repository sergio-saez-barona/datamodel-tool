<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ReferenceRelationship;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;

class CppReference extends EReference implements CodeEntityInterface
{
    use CppStructuralElementTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if ($this->isDerived() || $this->isRefinement()) {
            return;
        }

        $this->generateMember();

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
        $memberName = CppHelper::getMemberName($this);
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

        $impl->addSentence("return {$memberName}");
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
        $impl->addSentence("{$memberName} = {$paramName}");

        // Set the target back-reference on the other side
        $targetSetMethod = $this->getTargetMethodName("set");
        if ($targetSetMethod) {
            $impl->addSentence("{$paramName}->{$targetSetMethod}(getSharedThis())");
        }
    }

    private function generateUnsetCode(): void
    {
        $memberName = CppHelper::getMemberName($this);

        [$decl, $impl] = $this->createAccessMethod("unset");

        $decl->setReturn("void");
        $impl->setReturn("void");

        // Unlink the target back-reference before nullifying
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

    private function generateFindCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = CppHelper::getPtrType($this->getType()->getName());

        [$decl, $impl] = $this->createAccessMethod("find");

        $decl->setReturn($ptrType)->setSuffix("const");
        $decl->addParameter("key", "const std::string &");

        $impl->setReturn($ptrType)->setSuffix("const");
        $impl->addParameter("key", "const std::string &");
        $impl->addSentence("auto it = {$memberName}.find(key)");
        $impl->addSentence("return (it != {$memberName}.end()) ? it->second : nullptr");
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

        if ($cardinality instanceof MapCardinality) {
            $decl->addParameter("key", "std::string");
            $impl->addParameter("key", "std::string");

            $usedIndex = $cardinality->getUsedIndex();
            if (!empty($usedIndex)) {
                $indexMethod = $this->getIndexMethodName();
                $impl->addSentence("auto k = key.empty() ? {$paramName}->{$indexMethod}() : key");
                $impl->addSentence("{$memberName}[k] = {$paramName}");
            } else {
                $impl->addSentence("{$memberName}[key] = {$paramName}");
            }
        } else {
            $impl->addSentence("{$memberName}.push_back({$paramName})");
        }

        // Set the target back-reference on the added element
        $targetSetMethod = $this->getTargetMethodName("set");
        if ($targetSetMethod) {
            $impl->addSentence("{$paramName}->{$targetSetMethod}(getSharedThis())");
        }
    }

    private function generateRemoveCode(): void
    {
        $memberName = CppHelper::getMemberName($this);
        $ptrType = CppHelper::getPtrType($this->getType()->getName());
        $paramName = lcfirst($this->getType()->getName());
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("remove");

        $decl->setReturn("void");
        $decl->addParameter($paramName, $ptrType);

        $impl->setReturn("void");
        $impl->addParameter($paramName, $ptrType);

        // Unlink the target back-reference before removing
        $targetUnsetMethod = $this->getTargetMethodName("unset");
        if ($targetUnsetMethod) {
            $impl->addSentence("{$paramName}->{$targetUnsetMethod}()");
        }

        if ($cardinality instanceof MapCardinality) {
            $impl->addSentence("{$memberName}.erase({$paramName}->getName())");
        } else {
            $impl->addSentence("auto it = std::find({$memberName}.begin(), {$memberName}.end(), {$paramName})");
            $impl->addSentence("if (it != {$memberName}.end()) {$memberName}.erase(it)");
        }
    }
}
