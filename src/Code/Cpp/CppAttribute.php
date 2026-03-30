<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;
use ItiCps\Idmt\Model\Visibility;

class CppAttribute extends EAttribute implements CodeEntityInterface
{
    use CppStructuralElementTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if ($this->isDerived() || $this->isAlias()) {
            return;
        }

        $this->generateMember();

        if ($this->getVisibility() != Visibility::Internal) {
            $this->generateAccessMethods();
        }
    }

    private function generateGetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $cardinality = $this->getCardinality();
        $memberName = CppHelper::getMemberName($this);
        $returnType = $classifier->getTypeString($cardinality, TypeUsage::Return);

        [$decl, $impl] = $this->createAccessMethod("get");

        if ($cardinality->getKind() == CardinalityKind::Single) {
            $decl->setReturn($returnType)->setSuffix("const");
            $impl->setReturn($returnType)->setSuffix("const");
        } else {
            $decl->setReturn("const {$returnType} &")->setSuffix("const");
            $impl->setReturn("const {$returnType} &")->setSuffix("const");
        }

        $impl->addSentence("return {$memberName}");
    }

    private function generateSetterCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberName = CppHelper::getMemberName($this);
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);
        $paramName = "val" . ucfirst($this->getName());

        [$decl, $impl] = $this->createAccessMethod("set");

        $decl->setReturn("void");
        $decl->addParameter($paramName, $paramType);

        $impl->setReturn("void");
        $impl->addParameter($paramName, $paramType);
        $impl->addSentence("{$memberName} = {$paramName}");
    }

    private function generateUnsetCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberName = CppHelper::getMemberName($this);

        [$decl, $impl] = $this->createAccessMethod("unset");

        $decl->setReturn("void");
        $impl->setReturn("void");

        $defaultValue = $classifier->getDefaultValue($this->getCardinality());
        if ($this->getCardinality()->getKind() == CardinalityKind::Single) {
            if (!empty($defaultValue)) {
                $impl->addSentence("{$memberName} = {$defaultValue}");
            } else {
                $impl->addSentence("{$memberName} = {}");
            }
        } else {
            $impl->addSentence("{$memberName}.clear()");
        }
    }

    private function generateFindCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberName = CppHelper::getMemberName($this);
        $returnType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Return);

        [$decl, $impl] = $this->createAccessMethod("find");

        $decl->setReturn($returnType)->setSuffix("const");
        $decl->addParameter("key", "const std::string &");

        $impl->setReturn($returnType)->setSuffix("const");
        $impl->addParameter("key", "const std::string &");
        $impl->addSentence("auto it = {$memberName}.find(key)");
        $impl->addSentence("return (it != {$memberName}.end()) ? it->second : {}");
    }

    private function generateAddCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberName = CppHelper::getMemberName($this);
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);

        [$decl, $impl] = $this->createAccessMethod("add");

        $decl->setReturn("void");
        $decl->addParameter("value", $paramType);

        $impl->setReturn("void");
        $impl->addParameter("value", $paramType);
        $impl->addSentence("{$memberName}.push_back(value)");
    }

    private function generateRemoveCode(): void
    {
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $memberName = CppHelper::getMemberName($this);
        $paramType = $classifier->getTypeString(SingleCardinality::create(), TypeUsage::Parameter);

        [$decl, $impl] = $this->createAccessMethod("remove");

        $decl->setReturn("void");
        $decl->addParameter("value", $paramType);

        $impl->setReturn("void");
        $impl->addParameter("value", $paramType);

        if ($this->getCardinality() instanceof \ItiCps\Idmt\Model\MapCardinality) {
            $impl->addSentence("{$memberName}.erase(key)");
        } else {
            $impl->addSentence("auto it = std::find({$memberName}.begin(), {$memberName}.end(), value)");
            $impl->addSentence("if (it != {$memberName}.end()) {$memberName}.erase(it)");
        }
    }
}
