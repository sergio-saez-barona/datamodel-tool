<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\Permission;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

trait AdaStructuralElementTrait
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

        // Spec declaration
        $spec = CodeView::at("spec-public");
        $spec->addEmptyLine();
    }

    private function generateField(): void
    {
        $fields = CodeView::at("record-fields");

        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $fieldName = AdaHelper::getMemberName($this);
        $fieldType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Member);

        $defaultValue = $this->getInitValue()?->getValue()
            ?? $classifier->getDefaultValue($this->getCardinality());

        // IDML description comment
        $fields->addCommentLine($this->generateText());

        $value = (!empty($defaultValue)) ? $defaultValue : null;
        $fields->addVarDecl($fieldName, $fieldType, $value);
    }

    /**
     * Creates a subprogram declaration in the spec and returns the implementation in the body.
     * For derived members, the implementation goes to the template.
     */
    private function createAccessMethod(string $operation, bool $isFunction = false, string $returnType = ""): array
    {
        $methodName = AdaHelper::getMethodName($operation, $this);
        $isRef = ($this instanceof EReference);
        $isDerived = $this->isDerived();

        // Determine the container type name for the Self parameter
        // Access methods use the concrete type (no dispatching needed)
        $container = $this->getContainer();
        if ($container instanceof EClassType) {
            $selfType = AdaHelper::getTypeName($container);
        } elseif ($container instanceof EDataType) {
            $selfType = AdaHelper::getRecordName($container);
        } else {
            $selfType = "";
        }

        // Spec declaration
        $spec = CodeView::at("spec-public");

        if ($isFunction) {
            $declMethod = $spec->addFunction($methodName);
            $declMethod->setReturn($returnType);
        } else {
            $declMethod = $spec->addProcedure($methodName);
        }

        // Add Self parameter for tagged types
        if (!empty($selfType)) {
            $selfMode = $isFunction ? "in" : "in out";
            $declMethod->addParameter("Self", $selfType, $selfMode);
        }

        // Body implementation: template for derived, body for normal
        $implPlace = $isDerived ? "template-code" : "body";
        $impl = CodeView::at($implPlace);

        if ($isFunction) {
            $implMethod = $impl->addFunction($methodName, true);
            $implMethod->setReturn($returnType);
        } else {
            $implMethod = $impl->addProcedure($methodName, true);
        }

        // Add Self parameter to implementation too
        if (!empty($selfType)) {
            $selfMode = $isFunction ? "in" : "in out";
            $implMethod->addParameter("Self", $selfType, $selfMode);
        }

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

        return AdaHelper::getMethodName("get", $indexAttribute);
    }
}
