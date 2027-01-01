<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\ClassifierKind;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Model\Visibility;

class PhpAttribute extends EAttribute implements CodeEntityInterface
{
    use PhpStructuralElementTrait;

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
        
        $operation = "get";
        $methodCode = $this->createAccessMethod($operation);

        // Return type
        $this->setReturnType($this->getCardinality(), $methodCode);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberMethod, $methodName) = $this->getAliasedAttributeInfo($operation);
            $methodCode->addSentence("return \$this->{$memberMethod}()->{$methodName}()");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\${$memberName} = null");
            $methodCode->addEmptyLine();
            $methodCode->addSentence("return \${$memberName}");
        } else {
            // Actual getter
            $methodCode->addSentence("return \$this->{$memberName}");
        }
    }

    private function generateSetterCode(): void
    {
        $operation = "set";
        $methodCode = $this->createAccessMethod($operation);

        $attributeType = $this->getType()->getClassifier();

        // Parameter
        $paramName = lcfirst($this->getName());
        /** @var CodeClassifierInterface $attributeType */
        $paramType = $attributeType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $paramType);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberMethod, $methodName) = $this->getAliasedAttributeInfo($operation);
            $methodCode->addSentence("\$this->{$memberMethod}()->{$methodName}(\$$paramName)");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\$this->{$memberName} = null");
        } else {
            // Actual code
            $methodCode->addSentence("\$this->{$memberName} = \$$paramName");
        }
    }

    private function generateUnsetCode(): void
    {
        $operation = "unset";
        $methodCode = $this->createAccessMethod($operation);

        $attributeType = $this->getType()->getClassifier();

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberMethod, $methodName) = $this->getAliasedAttributeInfo($operation);
            $methodCode->addSentence("\$this->{$memberMethod}()->{$methodName}()");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\$this->{$memberName} = null");
        } else {
            // Actual code
            $defaultValue = $this->getInitValue()?->getValue() ?? $attributeType->getDefaultValue($this->getCardinality());
            
            $methodCode->addSentence("\$this->{$memberName} = $defaultValue");
        }
    }

    private function generateFindCode(): void
    {
        $operation = "find";
        $methodCode = $this->createAccessMethod($operation);

        $attributeCardinality = $this->getCardinality();
        $attributeType = $this->getType()->getClassifier();

        // Return type
        $this->setReturnType(SingleCardinality::createOptional(), $methodCode);

        // Parameter
        /** @var MapCardinality $attributeCardinality */
        if ($attributeType->getKind() == ClassifierKind::RecordType) {
            $paramName = lcfirst($attributeType->getName()) . ucfirst($attributeCardinality->getUsedIndex());
        } else {
            $paramName = "_key";
        }
        $methodCode->addParameter($paramName, "string");

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberMethod, $methodName) = $this->getAliasedAttributeInfo($operation);
            $methodCode->addSentence("return \$this->{$memberMethod}()->{$methodName}($paramName)");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\${$memberName} = null");
            $methodCode->addEmptyLine();
            $methodCode->addSentence("return \${$memberName}");
        } else {
            // Actual code
            $ifCode = $methodCode->addIf("array_key_exists(\$$paramName, \$this->{$memberName})");
            $ifCode->addSentence("return \$this->{$memberName}[\$$paramName]");
            $ifCode->at("else")->addSentence("return null");
        }
    }

    private function generateAddCode(): void
    {
        $operation = "add";
        $methodCode = $this->createAccessMethod($operation);

        $attributeCardinality = $this->getCardinality();
        $attributeType = $this->getType()->getClassifier();

        // Parameters

        // New element
        if ($attributeType->getKind() == ClassifierKind::BasicType) {
            $paramName = "value";
        } else {
            $paramName = lcfirst($this->getType()->getName());
        }

        $inputType = $attributeType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $inputType);

        // Key parameter
        if ($attributeCardinality instanceof MapCardinality) {
            $keyName = "_key";
            if (!empty($attributeCardinality->getUsedIndex())) {
                $methodCode->addParameter($keyName, "string", "", true);
            } else {
                $methodCode->addParameter($keyName, "string");
            }
        }

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberMethod, $methodName) = $this->getAliasedAttributeInfo($operation);
            if ($attributeCardinality->getKind() == CardinalityKind::Map) {
                $methodCode->addSentence("\$this->{$memberMethod}()->{$methodName}(\$$paramName, \$$keyName)");
            } else {
                $methodCode->addSentence("\$this->{$memberMethod}()->{$methodName}(\$$paramName)");
            }
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addEmptyLine();
        } else {
            // Actual code
            if ($attributeCardinality->getKind() == CardinalityKind::Map) {
                if ($attributeType->getKind() == ClassifierKind::RecordType) {
                    $indexKey = $this->getIndexKeyExpression("\$$paramName");
                    $ifCode = $methodCode->addIf("\$$keyName === ''");
                    $ifCode->addSentence("\$this->{$memberName}[{$indexKey}] = \$$paramName");
                    $ifCode->at("else")->addSentence("\$this->{$memberName}[\$$keyName] = \$$paramName");
                } else {
                    $methodCode->addSentence("\$this->{$memberName}[\$$keyName] = \$$paramName");
                }
            } else {
                $methodCode->addSentence("\$this->{$memberName}[] = \$$paramName");
            }
        }
    }

    private function generateRemoveCode(): void
    {
        $methodCode = $this->createAccessMethod("remove");
        $attributeCardinality = $this->getCardinality();
        $attributeType = $this->getType()->getClassifier();
        $memberName = PhpHelper::getMemberName($this);

        if ($attributeCardinality->getKind() == CardinalityKind::Map) {
            // Map: remove by key
            $methodCode->addParameter("_key", "string");

            if ($this->isAlias()) {
                list($memberMethod, $methodName) = $this->getAliasedAttributeInfo("remove");
                $methodCode->addSentence("\$this->{$memberMethod}()->{$methodName}(\$_key)");
            } elseif ($this->isDerived()) {
                $methodCode->addCommentLine("// TODO");
            } else {
                $methodCode->addSentence("unset(\$this->{$memberName}[\$_key])");
            }
        } else {
            // Array: remove by value
            $paramName = ($attributeType->getKind() == ClassifierKind::BasicType) ? "value" : lcfirst($this->getType()->getName());
            $inputType = $attributeType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
            $methodCode->addParameter($paramName, $inputType);

            if ($this->isAlias()) {
                list($memberMethod, $methodName) = $this->getAliasedAttributeInfo("remove");
                $methodCode->addSentence("\$this->{$memberMethod}()->{$methodName}(\${$paramName})");
            } elseif ($this->isDerived()) {
                $methodCode->addCommentLine("// TODO");
            } else {
                $methodCode->addSentence("\$_key = array_search(\${$paramName}, \$this->{$memberName})");
                $ifCode = $methodCode->addIf("\$_key !== false");
                $ifCode->addSentence("unset(\$this->{$memberName}[\$_key])");
            }
        }
    }

    private function generateDeleteCode(): void
    {
        $methodCode = $this->createAccessMethod("delete");
        $attributeType = $this->getType()->getClassifier();

        $paramName = ($attributeType->getKind() == ClassifierKind::BasicType) ? "value" : lcfirst($this->getType()->getName());
        $inputType = $attributeType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $inputType);

        if ($this->isAlias()) {
            list($memberMethod, $methodName) = $this->getAliasedAttributeInfo("delete");
            $methodCode->addSentence("\$this->{$memberMethod}()->{$methodName}(\${$paramName})");
        } elseif ($this->isDerived()) {
            $methodCode->addCommentLine("// TODO");
        } else {
            $indexKey = $this->getIndexKeyExpression("\${$paramName}");
            $removeMethodName = PhpHelper::getMethodName("remove", $this);
            $methodCode->addSentence("\$this->{$removeMethodName}({$indexKey})");
        }
    }
    // Helper methods
    //***************************************************************

    /**
     * @param string $operation
     * @return array
     */
    private function getAliasedAttributeInfo(string $operation): array
    {
        $aliasedReference = $this->findAliasedReference();
        $memberMethod = PhpHelper::getMethodName("get", $aliasedReference);

        $aliasedAttribute = $this->findAliasedAttribute($aliasedReference);
        $methodName = PhpHelper::getMethodName($operation, $aliasedAttribute);

        return array($memberMethod, $methodName);
    }

}
