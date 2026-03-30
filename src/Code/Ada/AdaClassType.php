<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class AdaClassType extends EClassType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $this->generateTypeCode();

        /** @var AdaAttribute $attribute */
        foreach ($this->getAttributes() as $attribute) {
            $attribute->generateCode();
        }

        /** @var AdaReference $reference */
        foreach ($this->getReferences() as $reference) {
            $reference->generateCode();
        }

        /** @var AdaOperation $operation */
        foreach ($this->getOperations() as $operation) {
            $operation->generateCode();
        }
    }

    private function generateTypeCode(): void
    {
        $typeName = AdaHelper::getTypeName($this);
        $accessName = AdaHelper::getAccessName($this);

        $spec = CodeView::at("spec-public");
        $specPrivate = CodeView::at("spec-private");

        // IDML description comment
        $spec->addCommentLine($this->generateText(false));

        if ($this->getSuperType()) {
            // Type extension: type Name is [abstract] new Parent with record ... end record;
            $parentType = AdaHelper::getTypeName($this->getParentClass());
            $typeExt = $spec->addTypeExtension($typeName, $parentType, $this->isAbstract());
            CodeView::link($typeExt, "record-fields");
        } else {
            // Root tagged type: type Name is [abstract] tagged [limited] record ... end record;
            $recordCode = $spec->addRecord($typeName, true, $this->isAbstract());
            CodeView::link($recordCode, "record-fields");
        }

        // Access type in private section
        $specPrivate->addTypeDecl($accessName, "access all {$typeName}'Class");

        $spec->addEmptyLine();
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $accessName = AdaHelper::getAccessName($this);

        if ($cardinality instanceof SingleCardinality) {
            return $accessName;
        }

        // TODO: Ada vectors/maps for access types
        return $accessName;
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }
        return "null";
    }
}
