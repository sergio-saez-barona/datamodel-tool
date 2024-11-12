<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Code\Core\View;
use ItiCps\Code\Php\PhpMember;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\Permission;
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
        $memberValue = $this->getInitValue()?->getValueString() ?? "";

        /** @var PhpMember $attribute */
        $member = $members->addMember($memberName, $memberType, $memberValue);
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
        $methodName = $this->getGetterName();
        $methodCode = $containerCode->addMethod($methodName);
        $methodCode->setVisibility(PhpHelper::getVisibility($this));
        // Type
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $returnType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Return);
        $methodCode->setReturn($returnType);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            $aliasedReference = $this->findAliasedReference();
            $memberName = PhpHelper::getMemberName($aliasedReference);
            $aliasedAttribute = $this->findAliasedAttribute($aliasedReference);
            $methodName = $aliasedAttribute->getGetterName();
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
        $methodName = "set" . ucfirst($this->getName());
        $methodCode = $containerCode->addMethod($methodName);
        $methodCode->setVisibility(PhpHelper::getVisibility($this));
        // Parameter
        $paramName = lcfirst($this->getName());
        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        $paramType = $classifier->getTypeString($this->getCardinality(),
            TypeUsage::Parameter, ParameterDirection::In);
        $methodCode->addParameter($paramName, $paramType);

        // Code
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isAlias()) {
            // Aliased attribute access
            $aliasedReference = $this->findAliasedReference();
            $memberName = PhpHelper::getMemberName($aliasedReference);
            $aliasedAttribute = $this->findAliasedAttribute($aliasedReference);
            $methodName = "set" . ucfirst($aliasedAttribute->getName());
            $methodCode->addSentence("\$this->{$memberName}->{$methodName}(\$$paramName)");
        } elseif ($this->isDerived()) {
            // Code template
            $methodCode->addCommentLine("// TODO");
            $methodCode->addSentence("\$this->{$memberName} = null");
        } else {
            // Actual getter
            $methodCode->addSentence("\$this->{$memberName} = \$$paramName");
        }
    }

    private function generateUnsetCode(Node $containerCode): void
    {

    }

    private function generateFindCode(Node $containerCode): void
    {

    }

    private function generateAddCode(Node $containerCode): void
    {

    }

    private function generateRemoveCode(Node $containerCode): void
    {

    }

}
