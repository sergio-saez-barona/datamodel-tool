<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class AdaDataType extends EDataType implements CodeClassifierInterface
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

        /** @var AdaOperation $operation */
        foreach ($this->getOperations() as $operation) {
            $operation->generateCode();
        }
    }

    private function generateTypeCode(): void
    {
        $typeName = AdaHelper::getRecordName($this);
        $spec = CodeView::at("spec-public");

        // IDML description comment
        $spec->addCommentLine($this->generateText(false));

        // Record type
        $recordCode = $spec->addRecord($typeName);
        CodeView::link($recordCode, "record-fields");

        $spec->addEmptyLine();
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $typeName = AdaHelper::getRecordName($this);

        if ($cardinality instanceof SingleCardinality) {
            return $typeName;
        }

        // TODO: Ada vectors for records
        return $typeName;
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        return "";
    }
}
