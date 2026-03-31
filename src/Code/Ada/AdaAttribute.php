<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;
use ItiCps\Idmt\Facades\CodeView;

class AdaAttribute extends EAttribute implements CodeEntityInterface
{
    use AdaStructuralElementTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if (!$this->isDerived() && !$this->isAlias()) {
            $this->generateField();
        }

        if ($this->getVisibility() != Visibility::Internal) {
            $this->generateAccessMethods();
        }
    }

    private function generateGetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Return);
        $fieldName = AdaHelper::getMemberName($this);

        if (!$this->isAlias() && !$this->isDerived()) {
            // Normal getter: expression function in spec, no body needed
            $methodName = AdaHelper::getMethodName("get", $this);
            $spec = CodeView::at("spec-public");

            $container = $this->getContainer();
            if ($container instanceof \ItiCps\Idmt\Model\EClassType) {
                $selfType = AdaHelper::getTypeName($container);
            } elseif ($container instanceof \ItiCps\Idmt\Model\EDataType) {
                $selfType = AdaHelper::getRecordName($container);
            } else {
                $selfType = "";
            }

            $func = $spec->addFunction($methodName);
            $func->setReturn($returnType);
            if (!empty($selfType)) {
                $func->addParameter("Self", $selfType, "in");
            }
            $func->setExpression("Self.{$fieldName}");
        } else {
            // Alias or derived: need declaration + body
            [$decl, $impl] = $this->createAccessMethod("get", true, $returnType);

            if ($this->isAlias()) {
                [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("get");
                $impl->addSentence("return {$refMethod} (Self)");
            } else {
                $impl->addCommentLine("TODO: To be implemented");
                $impl->addSentence("raise Program_Error");
            }
        }
    }

    private function generateSetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $fieldName = AdaHelper::getMemberName($this);
        $paramName = $fieldName;

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("set");
            $impl->addSentence("{$attrMethod} ({$refMethod} (Self), {$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $impl->addSentence("Self.{$fieldName} := {$paramName}");
        }
    }

    private function generateUnsetCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $fieldName = AdaHelper::getMemberName($this);

        [$decl, $impl] = $this->createAccessMethod("unset");

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("unset");
            $impl->addSentence("{$attrMethod} ({$refMethod} (Self))");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $defaultValue = $classifier->getDefaultValue($this->getCardinality());
            if (!empty($defaultValue)) {
                $impl->addSentence("Self.{$fieldName} := {$defaultValue}");
            }
        }
    }

    private function generateFindCode(): void
    {
        // TODO: Ada map find implementation
    }

    private function generateAddCode(): void
    {
        // TODO: Ada collection add implementation
    }

    private function generateRemoveCode(): void
    {
        // TODO: Ada collection remove implementation
    }

    private function getAliasedAttributeInfo(string $operation): array
    {
        $aliasedReference = $this->findAliasedReference();
        $refMethod = AdaHelper::getMethodName("get", $aliasedReference);

        $aliasedAttribute = $this->findAliasedAttribute($aliasedReference);
        $attrMethod = AdaHelper::getMethodName($operation, $aliasedAttribute);

        return [$refMethod, $attrMethod];
    }
}
