<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Code\Php\PhpMember;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\ClassifierKind;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\Permission;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;

class PhpAttribute extends EAttribute implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if (!$this->isDerived()) {
            $this->generateMember();
        }

        if ($this->getVisibility() != Visibility::Internal) {
            $this->generateMethods();
        }
    }

    private function generateMethods(): void
    {
        $methods = (!$this->isDerived() || $this->isAlias())
            ? CodeView::at("class.methods") : CodeView::at("trait.methods");

        if ($this->getPermissionKind() != Permission::WriteOnly) {
            $this->generateGetterCode($methods);

            if ($this->getCardinality()->getKind() == CardinalityKind::Map) {
                $this->generateFindCode($methods);
            }
        }

        if ($this->getPermissionKind() != Permission::ReadOnly) {
            if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
                $this->generateSetterCode($methods);
                $this->generateUnsetCode($methods);
            } else {
                $this->generateAddCode($methods);
                $this->generateRemoveCode($methods);
            }
        }
    }

    private function generateMember(): void
    {
        $members = CodeView::at("class.members");

        // Name
        $memberName = PhpHelper::getMemberName($this);

        // Type
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Member);

        // Default value
        $defaultValue = $this->getInitValue()?->getValue() ?? $this->getType()->getClassifier()->getDefaultValue($this->getCardinality());

        /** @var PhpMember $attribute */
        $member = $members->addMember($memberName, $memberType, $defaultValue);
        $member->setVisibility("private");
    }

    /**
     * @return string
     */
    public function getGetterName(): string
    {
        $prefix = ($value = $this->findAnnotationValue("eData", "prefix")) ? $value : "get";

        return $prefix . ucfirst($this->getName());
    }

    private function generateGetterCode(Node $containerCode): void
    {
        $prefix = ($value = $this->findAnnotationValue("eData", "prefix")) ? $value : "get";
        $methodCode = $this->createAccessMethod($prefix, $containerCode);

        // Return type
        $this->setReturnType($this->getCardinality(), $methodCode);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberName, $methodName) = $this->getAliasedAttributeInfo($prefix);
            $methodCode->addSentence("return \$this->{$memberName}->{$methodName}()");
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
        $prefix = "set";
        $methodCode = $this->createAccessMethod($prefix, $containerCode);

        $attributeCardinality = $this->getCardinality();
        $attributeType = $this->getType()->getClassifier();

        // Parameter
        $paramName = lcfirst($this->getName());
        /** @var CodeClassifierInterface $attributeType */
        $paramType = $attributeType->getTypeString($attributeCardinality, TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $paramType);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberName, $methodName) = $this->getAliasedAttributeInfo($prefix);
            $methodCode->addSentence("\$this->{$memberName}->{$methodName}(\$$paramName)");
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
        $prefix = "unset";
        $methodCode = $this->createAccessMethod($prefix, $containerCode);

        $attributeType = $this->getType()->getClassifier();

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberName, $methodName) = $this->getAliasedAttributeInfo($prefix);
            $methodCode->addSentence("\$this->{$memberName}->{$methodName}()");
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
        $prefix = "findIn";
        $methodCode = $this->createAccessMethod($prefix, $containerCode);

        $attributeCardinality = $this->getCardinality();
        $attributeType = $this->getType()->getClassifier();

        // Return type
        $this->setReturnType(SingleCardinality::createOptional(), $methodCode);

        // Parameter
        /** @var MapCardinality $attributeCardinality */
        $paramName = lcfirst($attributeType->getName()) . ucfirst($attributeCardinality->getUsedIndex());
        $methodCode->addParameter($paramName, "string");

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberName, $methodName) = $this->getAliasedAttributeInfo($prefix);
            $methodCode->addSentence("return \$this->{$memberName}->{$methodName}($paramName)");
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
        $prefix = "addTo";
        $methodCode = $this->createAccessMethod($prefix, $containerCode);

        $attributeCardinality = $this->getCardinality();
        $attributeType = $this->getType()->getClassifier();

        // Parameters

        // New element
        if ($attributeType->getKind() != ClassifierKind::BasicType) {
            $paramName = "value";
        } else {
            $paramName = lcfirst($this->getType()->getName());
        }
        $inputType = $attributeType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $inputType);

        // Key parameter
        if ($attributeCardinality->getKind() == CardinalityKind::Map) {
            $keyName = "key";
            $defaultValue = ($attributeType->getKind() == ClassifierKind::DataType) ? "\"\"" : null;
            $methodCode->addParameter($keyName, "string", $defaultValue);
        }

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberName, $methodName) = $this->getAliasedAttributeInfo($prefix);
            if ($attributeCardinality->getKind() == CardinalityKind::Map) {
                $methodCode->addSentence("\$this->{$memberName}->{$methodName}($paramName, $keyName)");
            } else {
                $methodCode->addSentence("\$this->{$memberName}->{$methodName}($paramName)");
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
                    $ifCode->addSentence("\$this->{$memberName}[\$$paramName->{$methodName}()] = $paramName");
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
        $prefix = "removeFrom";
        $methodCode = $this->createAccessMethod($prefix, $containerCode);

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
        if ($attributeCardinality->getKind() == CardinalityKind::Map) {
            $keyName = "key";
            $defaultValue = ($attributeType->getKind() == ClassifierKind::DataType) ? "\"\"" : null;
            $methodCode->addParameter($keyName, "string", $defaultValue);
        }

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            list($memberName, $methodName) = $this->getAliasedAttributeInfo($prefix);
            $methodCode->addSentence("\$this->{$memberName}->{$methodName}($paramName, $keyName)");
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
                $methodCode->addSentence("\$key = array_search(\$$paramName, \$this->{$memberName})");
                $ifCode = $methodCode->addIf("\$key !== false");
                $ifCode->addSentence("unset(\$this->{$memberName}[\$key])");
            }
        }
    }

    //***************************************************************
    // Helper methods
    //***************************************************************

    /**
     * @return string
     */
    private function getIndexMethodName(): string
    {
        /** @var EDataType $indexClassifier */
        $indexClassifier = $this->getType()->getClassifier();
        $indexAttribute = $indexClassifier->findInAttributes($this->getCardinality()->getUsedIndex());

        $prefix = ($value = $indexAttribute->findAnnotationValue("eData", "prefix")) ? $value : "get";

        return $prefix . ucfirst($indexAttribute->getName());
    }

    /**
     * @param string $prefix
     * @param Node $containerCode
     * @return PhpMethod
     */
    private function createAccessMethod(string $prefix, Node $containerCode): PhpMethod
    {
        $methodName = $prefix . ucfirst($this->getName());
        $methodCode = $containerCode->addMethod($methodName);
        $methodCode->setVisibility(PhpHelper::getVisibility($this));

        return $methodCode;
    }

    /**
     * @param ElementCardinality $returnCardinality
     * @param PhpMethod $methodCode
     * @return void
     */
    private function setReturnType(ElementCardinality $returnCardinality, PhpMethod $methodCode): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString($returnCardinality, TypeUsage::Return);
        $methodCode->setReturn($returnType);
    }

    /**
     * @param string $prefix
     * @return array
     */
    private function getAliasedAttributeInfo(string $prefix): array
    {
        $aliasedReference = $this->findAliasedReference();
        $memberName = PhpHelper::getMemberName($aliasedReference);
        $aliasedAttribute = $this->findAliasedAttribute($aliasedReference);
        $methodName = $prefix . ucfirst($aliasedAttribute->getName());
        return array($memberName, $methodName);
    }

}
