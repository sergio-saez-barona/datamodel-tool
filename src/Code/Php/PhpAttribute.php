<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\ClassifierKind;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;
use ItiCps\Idmt\Support\Std;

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
            $members = CodeView::at("class.members");

            $this->generateMember($members);
        }

        if ($this->getVisibility() != Visibility::Internal) {
            $methods = (!$this->isDerived() || $this->isAlias())
                ? CodeView::at("class.methods") : CodeView::at("trait.methods");

            $this->generateAccessMethods($methods);
        }
    }

    private function generateGetterCode(Node $containerCode): void
    {
        $operation = "get";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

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

    private function generateSetterCode(Node $containerCode): void
    {
        $operation = "set";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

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

    private function generateUnsetCode(Node $containerCode): void
    {
        $operation = "unset";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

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

    private function generateFindCode(Node $containerCode): void
    {
        $operation = "find";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

        $attributeCardinality = $this->getCardinality();
        $attributeType = $this->getType()->getClassifier();

        // Return type
        $this->setReturnType(SingleCardinality::createOptional(), $methodCode);

        // Parameter
        /** @var MapCardinality $attributeCardinality */
        if ($attributeType->getKind() == ClassifierKind::DataType) {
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

    private function generateAddCode(Node $containerCode): void
    {
        $operation = "add";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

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
                if ($attributeType->getKind() == ClassifierKind::DataType) {
                    $methodName = $this->getIndexMethodName();
                    $ifCode = $methodCode->addIf("\$$keyName === ''");
                    $ifCode->addSentence("\$this->{$memberName}[\$$paramName->{$methodName}()] = \$$paramName");
                    $ifCode->at("else")->addSentence("\$this->{$memberName}[\$$keyName] = \$$paramName");
                } else {
                    $methodCode->addSentence("\$this->{$memberName}[\$$keyName] = \$$paramName");
                }
            } else {
                $methodCode->addSentence("\$this->{$memberName}[] = \$$paramName");
            }
        }
    }

    private function generateRemoveCode(Node $containerCode): void
    {
        $operation = "remove";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

        $attributeCardinality = $this->getCardinality();
        $attributeType = $this->getType()->getClassifier();

        // Parameters

        // Element to be removed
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
            $methodCode->addSentence("\$this->{$memberMethod}()->{$methodName}(\$$paramName, \$$keyName)");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addEmptyLine();
        } else {
            // Actual code
            if ($attributeCardinality->getKind() == CardinalityKind::Map) {
                if ($attributeType->getKind() == ClassifierKind::DataType) {
                    $methodName = $this->getIndexMethodName();
                    $ifCode = $methodCode->addIf("\$$keyName === ''");
                    $ifCode->addSentence("unset(\$this->{$memberName}[\$$paramName->{$methodName}()])");
                    $ifCode->at("else")->addSentence("unset(\$this->{$memberName}[\$$keyName])");
                } else {
                    $methodCode->addSentence("unset(\$this->{$memberName}[\$$keyName])");
                }
            } else {
                $methodCode->addSentence("\$_key = array_search(\$$paramName, \$this->{$memberName})");
                $ifCode = $methodCode->addIf("\$_key !== false");
                $ifCode->addSentence("unset(\$this->{$memberName}[\$_key])");
            }
        }
    }

    //***************************************************************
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
