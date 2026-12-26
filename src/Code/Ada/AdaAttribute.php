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
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $needsConversion = AdaHelper::needsStringConversion($classifier);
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
                $impl->addSentence("{$target}.{$fieldName} := {$defaultValue}");
            } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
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

        $decl->addParameter("Key", "String");
        $impl->addParameter("Key", "String");

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
            $impl->addSentence("raise Program_Error");
        } else {
            $target = $this->getTargetPrefix();
            $impl->at("decls")->addVarDecl("Cursor", "{$mapPkg}.Cursor",
                "{$mapPkg}.Find ({$target}.{$fieldName}, Key)");
            $ifCode = $impl->addIf("{$mapPkg}.Has_Element (Cursor)");
            $ifCode->addSentence("return {$mapPkg}.Element (Cursor)");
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
        } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $usedIndex = $cardinality->getUsedIndex();

            $decl->addParameter("Key", "String", "", "", true);
            $impl->addParameter("Key", "String", "", "", true);

            if (!empty($usedIndex)) {
                $indexKey = $this->getIndexKeyExpression($paramName);
                $impl->at("decls")->addVarDecl("Actual_Key", "constant String",
                    "(if Key /= \"\" then Key else {$indexKey})");
                $impl->addSentence("{$mapPkg}.Include ({$target}.{$fieldName}, Actual_Key, {$paramName})");
            } else {
                $impl->addSentence("{$mapPkg}.Include ({$target}.{$fieldName}, Key, {$paramName})");
            }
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

        if ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } elseif ($cardinality instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            $target = $this->getTargetPrefix();
            $mapPkg = AdaHelper::getMapPackageName($this->getType()->getName());
            $decl->addParameter("Key", "String");
            $impl->addParameter("Key", "String");
            $impl->addSentence("{$mapPkg}.Delete ({$target}.{$fieldName}, Key)");
        } else {
            $target = $this->getTargetPrefix();
            $vecPkg = AdaHelper::getVectorPackageName($this->getType()->getName());
            $decl->addParameter("Index", "Natural");
            $impl->addParameter("Index", "Natural");
            $impl->addSentence("{$vecPkg}.Delete ({$target}.{$fieldName}, Index)");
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
        } else {
            $indexKey = $this->getIndexKeyExpression($paramName);
            $removeMethodName = AdaHelper::getMethodName("remove", $this);
            $target = $this->getTargetPrefix();
            $impl->addSentence("{$target}.{$removeMethodName} ({$indexKey})");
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
