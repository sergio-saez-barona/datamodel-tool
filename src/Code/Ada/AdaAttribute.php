<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Model\Visibility;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Support\Std;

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
            $impl->addSentence("return {$target}.{$refMethod}.{$attrMethod}");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("return (raise Program_Error with \"To be implemented\")");
        } else {
            $target = $this->getTargetPrefix();
            $single = $this->getCardinality()->getKind() == \Ssaezba\DataModel\Model\CardinalityKind::Single;
            $needsConversion = $single && AdaHelper::needsStringConversion($classifier);
            if ($needsConversion) {
                $impl->addSentence("return To_String ({$target}.{$fieldName})");
            } else {
                $impl->addSentence("return {$target}.{$fieldName}");
            }
        }
    }

    private function generateSetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $fieldName = AdaHelper::getFieldName($this);
        $paramName = AdaHelper::getParamName($this);

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("set");
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$refMethod}.{$attrMethod} ({$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $needsConversion = AdaHelper::needsStringConversion($classifier);
            if ($needsConversion) {
                $impl->addSentence("{$target}.{$fieldName} := To_Unbounded_String ({$paramName})");
            } else {
                $impl->addSentence("{$target}.{$fieldName} := {$paramName}");
            }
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
            $impl->addSentence("{$target}.{$refMethod}.{$attrMethod}");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            if ($cardinality->getKind() == \Ssaezba\DataModel\Model\CardinalityKind::Single) {
                $defaultValue = $this->getInitValue()?->getValue()
                    ?? $classifier->getDefaultValue($cardinality);
                if ($classifier->getFullName() === Std::EString) {
                    $defaultValue = "To_Unbounded_String ($defaultValue)";
                }
                if ($defaultValue === "") {
                    // A record has no default value expression: the default initialization of a variable
                    $fieldType = $classifier->getTypeString($cardinality, TypeUsage::Member);
                    $impl->at("decls")->addVarDecl("Default_Value", $fieldType);
                    $impl->addSentence("{$target}.{$fieldName} := Default_Value");
                } else {
                    $impl->addSentence("{$target}.{$fieldName} := {$defaultValue}");
                }
            } else {
                $impl->addSentence("{$target}.{$fieldName}.Clear");
            }
        }
    }

    private function generateFindCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Return);
        $fieldName = AdaHelper::getFieldName($this);
        [$decl, $impl] = $this->createAccessMethod("find", true, $returnType);

        $decl->addParameter("Key", "String");
        $impl->addParameter("Key", "String");

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("return (raise Program_Error with \"To be implemented\")");
        } else {
            $target = $this->getTargetPrefix();
            $ifCode = $impl->addIf("{$target}.{$fieldName}.Contains (Key)");
            $element = "{$target}.{$fieldName}.Element (Key)";
            $ifCode->addSentence("return " . ($this->usesUnboundedElements() ? "To_String ({$element})" : $element));
            $ifCode->at("else")->addSentence("raise Constraint_Error with \"Key not found\"");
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
            $impl->addSentence("null");
        } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $usedIndex = $cardinality->getUsedIndex();
            $value = $this->usesUnboundedElements() ? "To_Unbounded_String ({$paramName})" : $paramName;

            $decl->addParameter("Key", "String", "", "", true);
            $impl->addParameter("Key", "String", "", "", true);

            if (!empty($usedIndex)) {
                $indexKey = $this->getIndexKeyExpression($paramName);
                $impl->at("decls")->addVarDecl("Actual_Key", "constant String",
                    "(if Key /= \"\" then Key else {$indexKey})");
                $impl->addSentence("{$target}.{$fieldName}.Include (Actual_Key, {$value})");
            } else {
                $impl->addSentence("{$target}.{$fieldName}.Include (Key, {$value})");
            }
        } else {
            $target = $this->getTargetPrefix();
            $value = $this->usesUnboundedElements() ? "To_Unbounded_String ({$paramName})" : $paramName;
            $impl->addSentence("{$target}.{$fieldName}.Append ({$value})");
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

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("null");
        } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $decl->addParameter("Key", "String");
            $impl->addParameter("Key", "String");
            $impl->addSentence("{$target}.{$fieldName}.Exclude (Key)");
        } else {
            $target = $this->getTargetPrefix();
            $decl->addParameter("Index", AdaHelper::getIndexTypeName());
            $impl->addParameter("Index", AdaHelper::getIndexTypeName());
            $impl->addSentence("{$target}.{$fieldName}.Delete (Index)");
        }
    }

    private function generateDeleteCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);

        [$decl, $impl] = $this->createAccessMethod("delete");

        $paramName = "Element";
        $decl->addParameter($paramName, $paramType);
        $impl->addParameter($paramName, $paramType);

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("delete");
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$refMethod}.{$attrMethod} ({$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("null");
        } else {
            $indexKey = $this->getIndexKeyExpression($paramName);
            $removeMethodName = AdaHelper::getMethodName("remove", $this);
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$removeMethodName} ({$indexKey})");
        }
    }

    /**
     * The containers of EString keep Unbounded_String elements; the accessors use String
     */
    private function usesUnboundedElements(): bool
    {
        return AdaHelper::needsStringConversion($this->getType()->getClassifier());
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
