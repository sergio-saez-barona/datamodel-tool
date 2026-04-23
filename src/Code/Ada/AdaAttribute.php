<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Support\Std;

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
        $fieldName = AdaHelper::getFieldName($this);

        [$decl, $impl] = $this->createAccessMethod("get", true, $returnType);

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("get");
            $target = $this->getTargetPrefix();
            $impl->addSentence("return {$refMethod} ({$target})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->addSentence("return {$target}.{$fieldName}");
        }
    }

    private function generateSetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $fieldName = AdaHelper::getFieldName($this);
        $paramName = AdaHelper::getMemberName($this);

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("set");
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$attrMethod} ({$refMethod} ({$target}), {$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$fieldName} := {$paramName}");
        }
    }

    private function generateUnsetCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $fieldName = AdaHelper::getFieldName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("unset");

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("unset");
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$attrMethod} ({$refMethod} ({$target}))");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            if ($cardinality->getKind() == \ItiCps\Idmt\Model\CardinalityKind::Single) {
                $defaultValue = $this->getInitValue()?->getValue()
                    ?? $classifier->getDefaultValue($cardinality);
                if ($classifier->getFullName() === Std::EString) {
                    $defaultValue = "To_Unbounded_String ($defaultValue)";
                }
                $impl->addSentence("{$target}.{$fieldName} := {$defaultValue}");
            } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
                $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
                $impl->addSentence("{$mapPkg}.Clear ({$target}.{$fieldName})");
            } else {
                $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
                $impl->addSentence("{$vecPkg}.Clear ({$target}.{$fieldName})");
            }
        }
    }

    private function generateFindCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Return);
        $fieldName = AdaHelper::getFieldName($this);
        $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());

        [$decl, $impl] = $this->createAccessMethod("find", true, $returnType);

        $decl->addParameter("Key", "Unbounded_String");
        $impl->addParameter("Key", "Unbounded_String");

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->at("decls")->addVarDecl("Cursor", "{$mapPkg}.Cursor", "{$mapPkg}.Find ({$target}.{$fieldName}, Key)");
            $impl->addIf("{$mapPkg}.Has_Element (Cursor)")
                ->addSentence("return {$mapPkg}.Element (Cursor)");
        }
    }

    private function generateAddCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $fieldName = AdaHelper::getFieldName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("add");

        $paramName = "Element";
        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $decl->addParameter("Key", "Unbounded_String");
            $impl->addParameter("Key", "Unbounded_String");
            $impl->addSentence("{$mapPkg}.Insert ({$target}.{$fieldName}, Key, {$paramName})");
        } else {
            $target = $this->getTargetPrefix();
            $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
            $impl->addSentence("{$vecPkg}.Append ({$target}.{$fieldName}, {$paramName})");
        }
    }

    private function generateRemoveCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $fieldName = AdaHelper::getFieldName($this);
        $cardinality = $this->getCardinality();

        [$decl, $impl] = $this->createAccessMethod("remove");

        $paramName = "Element";
        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } elseif ($cardinality instanceof \ItiCps\Idmt\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $decl->addParameter("Key", "Unbounded_String");
            $impl->addParameter("Key", "Unbounded_String");
            $impl->addSentence("{$mapPkg}.Delete ({$target}.{$fieldName}, Key)");
        } else {
            $impl->addCommentLine("TODO: Vector remove by value");
        }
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
