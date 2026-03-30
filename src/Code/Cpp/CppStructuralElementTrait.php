<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\Permission;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

trait CppStructuralElementTrait
{
    private function generateAccessMethods(): void
    {
        if ($this->getPermissionKind() != Permission::WriteOnly) {
            $this->generateGetterCode();

            if ($this->getCardinality()->getKind() == CardinalityKind::Map) {
                $this->generateFindCode();
            }
        }

        if ($this->getPermissionKind() != Permission::ReadOnly) {
            if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
                $this->generateSetterCode();
            } else {
                $this->generateAddCode();
                $this->generateRemoveCode();
            }
            $this->generateUnsetCode();
        }
    }

    private function generateMember(): void
    {
        $members = CodeView::at("class.members");

        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberName = CppHelper::getMemberName($this);
        $memberType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Member);

        $defaultValue = $this->getInitValue()?->getValue()
            ?? $classifier->getDefaultValue($this->getCardinality());

        $members->addCommentLine($this->generateText());
        $value = (!empty($defaultValue)) ? $defaultValue : null;
        $members->addMember($memberName, $memberType, $value);
    }

    /**
     * Creates a method declaration in the header and returns the implementation method in the source.
     * Both share the same name, return type and parameters.
     */
    private function createAccessMethod(string $operation): array
    {
        $methodName = CppHelper::getMethodName($operation, $this);
        $className = $this->getContainer()->getName();
        $memberName = CppHelper::getMemberName($this);
        $isRef = ($this instanceof EReference);
        $kind = $isRef ? "reference" : "attribute";
        $cardinalityKind = $this->getCardinality()->getKind();
        $typeName = $this->getType()->getName();
        $collectionKind = ($cardinalityKind == CardinalityKind::Map) ? "map" : "list";

        // PHPDoc-style comment for the header declaration
        $doc = match ($operation) {
            "get" => ($cardinalityKind == CardinalityKind::Single)
                ? "Returns {$kind} #{$memberName}"
                : "Returns the {$collectionKind} of {$kind}s in #{$memberName}",
            "set" => "Sets {$kind} #{$memberName}",
            "unset" => ($cardinalityKind == CardinalityKind::Single)
                ? "Unsets {$kind} #{$memberName}"
                : "Clears the {$collectionKind} of {$kind}s in #{$memberName}",
            "find" => "Finds a #{$typeName} in {$collectionKind} #{$memberName}, nullptr otherwise",
            "add" => "Adds a #{$typeName} to the {$collectionKind} in #{$memberName}",
            "remove" => "Removes a #{$typeName} from the {$collectionKind} in #{$memberName}",
            default => "",
        };

        $decl = CodeView::at("class.methods.public");
        if (!empty($doc)) {
            $decl->addCommentBlock($doc, true);
        }

        // Declaration (no body)
        $declMethod = $decl->addMethod($methodName);

        // Implementation (with body) — same comment as header
        $impl = CodeView::at("impl");
        if (!empty($doc)) {
            $impl->addCommentBlock($doc, true);
        }
        $implMethod = $impl->addMethod("{$className}::{$methodName}", true);

        return [$declMethod, $implMethod];
    }

    /**
     * @return string
     */
    private function getIndexMethodName(): string
    {
        $indexClassifier = $this->getType()->getClassifier();
        if ($indexClassifier instanceof EDataType) {
            $indexAttribute = $indexClassifier->findInAttributes($this->getCardinality()->getUsedIndex());
        } else {
            /** @var EClassType $indexClassifier */
            $indexAttribute = $indexClassifier->findAttribute($this->getCardinality()->getUsedIndex());
        }

        return CppHelper::getMethodName("get", $indexAttribute);
    }
}
