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
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Model\Visibility;

class CppAttribute extends EAttribute implements CodeEntityInterface
{
    use CppStructuralElementTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if (!$this->isDerived() && !$this->isAlias()) {
            $this->generateMember();
        }

        if ($this->getVisibility() != Visibility::Internal) {
            $this->generateAccessMethods();
        }
    }

    private function generateGetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $cardinality = $this->getCardinality();
        $returnType = $classifier->getTypeString($cardinality, TypeUsage::Return);

        [$decl, $impl] = $this->createAccessMethod("get");

        if ($cardinality->getKind() == CardinalityKind::Single) {
            $decl->setReturn($returnType)->setSuffix("const");
            $impl->setReturn($returnType)->setSuffix("const");
        } else {
            $decl->setReturn("const {$returnType} &")->setSuffix("const");
            $impl->setReturn("const {$returnType} &")->setSuffix("const");
        }

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("get");
            $impl->addSentence("return {$refMethod}()->{$attrMethod}()");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $impl->addSentence("return " . CppHelper::getMemberName($this));
        }
    }

    private function generateSetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $paramName = "val" . ucfirst($this->getName());

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->setReturn("void");
        $decl->addParameter($paramName, $paramType);

        $impl->setReturn("void");
        $impl->addParameter($paramName, $paramType);

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("set");
            $impl->addSentence("{$refMethod}()->{$attrMethod}({$paramName})");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $impl->addSentence(CppHelper::getMemberName($this) . " = {$paramName}");
        }
    }

    private function generateUnsetCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();

        [$decl, $impl] = $this->createAccessMethod("unset");

        $decl->setReturn("void");
        $impl->setReturn("void");

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("unset");
            $impl->addSentence("{$refMethod}()->{$attrMethod}()");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $memberName = CppHelper::getMemberName($this);
            $defaultValue = $classifier->getDefaultValue($this->getCardinality());
            if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
                $impl->addSentence("{$memberName} = " . ($defaultValue !== "" ? $defaultValue : "{}"));
            } else {
                $impl->addSentence("{$memberName}.clear()");
            }
        }
    }

    private function generateFindCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Return);

        [$decl, $impl] = $this->createAccessMethod("find");

        $decl->setReturn($returnType)->setSuffix("const");
        $decl->addParameter("key", "const std::string &");

        $impl->setReturn($returnType)->setSuffix("const");
        $impl->addParameter("key", "const std::string &");

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("find");
            $impl->addSentence("return {$refMethod}()->{$attrMethod}(key)");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $memberName = CppHelper::getMemberName($this);
            $impl->addSentence("auto it = {$memberName}.find(key)");
            $impl->addSentence("return (it != {$memberName}.end()) ? it->second : {$returnType}()");
        }
    }

    private function generateAddCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);

        [$decl, $impl] = $this->createAccessMethod("add");

        $decl->setReturn("void");
        $decl->addParameter("value", $paramType);

        $impl->setReturn("void");
        $impl->addParameter("value", $paramType);

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("add");
            $impl->addSentence("{$refMethod}()->{$attrMethod}(value)");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            if ($this->getCardinality() instanceof \Ssaezba\DataModel\Model\MapCardinality) {
                $decl->addParameter("key", "const std::string &");
                $impl->addParameter("key", "const std::string &");
                $impl->addSentence(CppHelper::getMemberName($this) . "[key] = value");
            } else {
                $impl->addSentence(CppHelper::getMemberName($this) . ".push_back(value)");
            }
        }
    }

    private function generateRemoveCode(): void
    {
        $memberName = CppHelper::getMemberName($this);

        [$decl, $impl] = $this->createAccessMethod("remove");

        if ($this->getCardinality() instanceof \Ssaezba\DataModel\Model\MapCardinality) {
            // Map: remove by key
            $decl->setReturn("void");
            $decl->addParameter("key", "const std::string &");

            $impl->setReturn("void");
            $impl->addParameter("key", "const std::string &");

            if ($this->isAlias()) {
                [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("remove");
                $impl->addSentence("{$refMethod}()->{$attrMethod}(key)");
            } elseif ($this->isDerived()) {
                $impl->addCommentLine("TODO: To be implemented");
            } else {
                $impl->addSentence("{$memberName}.erase(key)");
            }
        } else {
            // Array: remove by value
            /** @var CodeClassifierInterface $classifier */
            $classifier = $this->getType()->getClassifier();
            $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);

            $decl->setReturn("void");
            $decl->addParameter("value", $paramType);

            $impl->setReturn("void");
            $impl->addParameter("value", $paramType);

            if ($this->isAlias()) {
                [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("remove");
                $impl->addSentence("{$refMethod}()->{$attrMethod}(value)");
            } elseif ($this->isDerived()) {
                $impl->addCommentLine("TODO: To be implemented");
            } else {
                $impl->addSentence("auto it = std::find({$memberName}.begin(), {$memberName}.end(), value)");
                $impl->addSentence("if (it != {$memberName}.end()) {$memberName}.erase(it)");
            }
        }
    }

    private function generateDeleteCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);

        [$decl, $impl] = $this->createAccessMethod("delete");

        $decl->setReturn("void");
        $decl->addParameter("value", $paramType);

        $impl->setReturn("void");
        $impl->addParameter("value", $paramType);

        if ($this->isAlias()) {
            [$refMethod, $attrMethod] = $this->getAliasedAttributeInfo("delete");
            $impl->addSentence("{$refMethod}()->{$attrMethod}(value)");
        } elseif ($this->isDerived()) {
            $impl->addCommentLine("TODO: To be implemented");
        } else {
            $indexKey = $this->getIndexKeyExpression("value");
            $removeMethodName = CppHelper::getMethodName("remove", $this);
            $impl->addSentence("{$removeMethodName}({$indexKey})");
        }
    }

    /**
     * Returns [referenceGetterMethod, aliasedAttributeMethod] for the given operation
     */
    private function getAliasedAttributeInfo(string $operation): array
    {
        $aliasedReference = $this->findAliasedReference();
        $refMethod = CppHelper::getMethodName("get", $aliasedReference);

        $aliasedAttribute = $this->findAliasedAttribute($aliasedReference);
        $attrMethod = CppHelper::getMethodName($operation, $aliasedAttribute);

        return [$refMethod, $attrMethod];
    }
}
