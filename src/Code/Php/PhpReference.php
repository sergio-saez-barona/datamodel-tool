<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\ReferenceRelationship;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;
use ItiCps\Idmt\Support\Std;

class PhpReference extends EReference implements CodeEntityInterface
{
    use PhpStructuralElementTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if (!$this->isDerived() && !$this->isRefinement()) {
            $members = CodeView::at("class.members");

            $this->generateMember($members);
        }

        if ($this->getVisibility() != Visibility::Internal) {
            $methods = (!$this->isDerived() || $this->isRefinement())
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
        if ($this->isRefinement()) {
            // Refined reference access
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());
            $refinedClass = PhpHelper::getClassName($this->getTypeClass());
            $methodCode->addSentence("\${$memberName} = \$this->{$memberMethod}()");
            $methodCode->addSentence("return (\${$memberName} instanceof {$refinedClass}) ? \${$memberName} : null");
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

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getTypeClass();

        // Parameter
        $paramName = lcfirst($this->getName());
        /** @var CodeClassifierInterface $referenceType */
        $paramType = $referenceType->getTypeString($referenceCardinality, TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $paramType);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());
            $methodCode->addSentence("\$this->{$memberMethod}(\$$paramName)");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\$this->{$memberName} = null");
        } else {
            // Actual code
            $methodCode->addSentence("\$this->{$memberName} = \$$paramName");

            switch ($this->getRelationKind()) {
                case ReferenceRelationship::Containment:
                    if ($referenceType->isSerializable()) {
                        $methodName = "set" . ucfirst(Std::EContainer);
                        $methodCode->addSentence("\$this->{$memberName}->{$methodName}(\$this)");
                    }
                case ReferenceRelationship::Owner:
                    if (!empty($target = $this->getTarget())) {
                        $counterpart = $referenceType->findReference($target);
                        $memberMethod = PhpHelper::getMethodName("set", $counterpart);
                        $methodCode->addSentence("\$this->{$memberName}->{$memberMethod}(\$this)");
                    }
            }
        }
    }

    private function generateUnsetCode(Node $containerCode): void
    {
        $operation = "unset";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getTypeClass();

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());
            $methodCode->addSentence("\$this->{$memberMethod}()");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\$this->{$memberName} = null");
        } else {
            // Remove previous links on bidirectional relationships
            $nestedCode = CodeFactory::createTextBlock();
            $unsetPending = false;
            $previousName = "_element";
            switch ($this->getRelationKind()) {
                case ReferenceRelationship::Containment:
                    if ($referenceType->isSerializable()) {
                        $unsetPending = true;
                        $nestedCode->addSentence("\${$previousName}->unsetEContainer()");
                    }
                case ReferenceRelationship::Owner:
                    if (!empty($target = $this->getTarget())) {
                        $unsetPending = true;
                        $counterpart = $referenceType->findReference($target);
                        $memberMethod = PhpHelper::getMethodName("unset", $counterpart);
                        $nestedCode->addSentence("\${$previousName}->{$memberMethod}()");
                    }
            }

            if ($unsetPending) {
                if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
                    $methodCode->addSentence("\${$previousName} = \$this->{$memberName}");
                    $ifCode = $methodCode->addIf("!is_null(\${$previousName})");
                    $ifCode->appendContents($nestedCode);
                } else {
                    $forCode = $methodCode->addForEach("\$this->{$memberName}", "\${$previousName}");
                    $forCode->appendContents($nestedCode);
                }
            }

            // Actual code
            // $defaultValue = $this->getInitValue()?->getValue() ?? $referenceType->getDefaultValue($this->getCardinality());

            $defaultValue = $referenceType->getDefaultValue($referenceCardinality);
            $methodCode->addSentence("\$this->{$memberName} = $defaultValue");
        }
    }

    private function generateFindCode(Node $containerCode): void
    {
        $operation = "find";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getType()->getClassifier();

        // Return type
        $this->setReturnType(SingleCardinality::createOptional(), $methodCode);

        // Parameter
        /** @var MapCardinality $referenceCardinality */
        // $paramName = lcfirst($referenceType->getName()) . ucfirst($referenceCardinality->getUsedIndex());
        $paramName = "_key";
        $methodCode->addParameter($paramName, "string");

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());
            $refinedClass = PhpHelper::getClassName($this->getTypeClass());
            $methodCode->addSentence("\${$memberName} = \$this->{$memberMethod}(\$$paramName)");
            $methodCode->addSentence("return (\${$memberName} instanceof {$refinedClass}) ? \${$memberName} : null");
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

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getTypeClass();

        // Parameters

        // New element
        $paramName = lcfirst($this->getType()->getName());

        $inputType = $referenceType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $inputType);

        // Key parameter
        if ($referenceCardinality instanceof MapCardinality) {
            $keyName = "_key";
            if (!empty($referenceCardinality->getUsedIndex())) {
                $methodCode->addParameter($keyName, "string", "", true);
            } else {
                $methodCode->addParameter($keyName, "string");
            }
        }

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $baseClass = PhpHelper::getClassName($this->findRefinedReference()->getTypeClass());
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());

            $ifCode = $methodCode->addIf("\$$paramName instanceof {$baseClass}");
            if ($referenceCardinality->getKind() == CardinalityKind::Map) {
                $ifCode->addSentence("\$this->{$memberMethod}(\$$paramName, \$$keyName)");
            } else {
                $ifCode->addSentence("\$this->{$memberMethod}(\$$paramName)");
            }
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addEmptyLine();
        } else {
            // Actual code
            if ($referenceCardinality instanceof MapCardinality) {
                if (!empty($referenceCardinality->getUsedIndex())) {
                    $methodName = $this->getIndexMethodName();
                    $methodCode->addSentence("\${$keyName} = (\$$keyName === '') ? \$$paramName->{$methodName}() : \$$keyName");
                }
                $methodCode->addSentence("\$this->{$memberName}[\$$keyName] = \$$paramName");
            } else {
                $methodCode->addSentence("\$this->{$memberName}[] = \$$paramName");
            }

            // Default container and target links
            switch ($this->getRelationKind()) {
                case ReferenceRelationship::Containment:
                    if ($referenceType->isSerializable()) {
                        $methodCode->addSentence("\${$paramName}->setEContainer(\$this)");
                    }
                case ReferenceRelationship::Owner:
                    if (!empty($target = $this->getTarget())) {
                        $counterpart = $referenceType->findReference($target);
                        $memberMethod = PhpHelper::getMethodName("set", $counterpart);
                        $methodCode->addSentence("\${$paramName}->{$memberMethod}(\$this)");
                    }
            }

        }
    }

    private function generateRemoveCode(Node $containerCode): void
    {
        $operation = "remove";
        $methodCode = $this->createAccessMethod($operation, $containerCode);

        $referenceCardinality = $this->getCardinality();
        $referenceType = $this->getType()->getClassifier();

        // Parameters

        // Element to be removed
        $paramName = lcfirst($this->getType()->getName());

        $inputType = $referenceType->getTypeString(SingleCardinality::create(), TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $inputType);

        // Key parameter
        if ($referenceCardinality instanceof MapCardinality) {
            $keyName = "_key";
            if (!empty($referenceCardinality->getUsedIndex())) {
                $methodCode->addParameter($keyName, "string", "", true);
            } else {
                $methodCode->addParameter($keyName, "string");
            }
        }

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isRefinement()) {
            // Refined reference access
            $baseClass = PhpHelper::getClassName($this->findRefinedReference()->getTypeClass());
            $memberMethod = PhpHelper::getMethodName($operation, $this->findRefinedReference());

            $ifCode = $methodCode->addIf("\$$paramName instanceof {$baseClass}");
            if ($referenceCardinality->getKind() == CardinalityKind::Map) {
                $ifCode->addSentence("\$this->{$memberMethod}(\$$paramName, \$$keyName)");
            } else {
                $ifCode->addSentence("\$this->{$memberMethod}(\$$paramName)");
            }
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addEmptyLine();
        } else {
            // Actual code
            if ($referenceCardinality instanceof MapCardinality) {
                if (!empty($referenceCardinality->getUsedIndex())) {
                    $methodName = $this->getIndexMethodName();
                    $methodCode->addSentence("\${$keyName} = (\$$keyName === '') ? \$$paramName->{$methodName}() : \$$keyName");
                }
                $ifCode = $methodCode->addIf("array_key_exists(\${$keyName}, \$this->{$memberName})");
                $ifCode->addSentence("unset(\$this->{$memberName}[\$$keyName])");
            } else {
                $methodCode->addSentence("\$_key = array_search(\$$paramName, \$this->{$memberName})");
                $ifCode = $methodCode->addIf("\$_key !== false");
                $ifCode->addSentence("unset(\$this->{$memberName}[\$_key])");
            }

            // Default container and target links
            switch ($this->getRelationKind()) {
                case ReferenceRelationship::Containment:
                    if ($referenceType->isSerializable()) {
                        $ifCode->addSentence("\${$paramName}->unsetEContainer()");
                    }
                case ReferenceRelationship::Owner:
                    if (!empty($target = $this->getTarget())) {
                        $counterpart = $referenceType->findReference($target);
                        $memberMethod = PhpHelper::getMethodName("unset", $counterpart);
                        $ifCode->addSentence("\${$paramName}->{$memberMethod}()");
                    }
            }
        }
    }

}
