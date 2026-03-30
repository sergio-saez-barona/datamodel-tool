<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\DataKind;
use ItiCps\Idmt\Model\EOperation;
use ItiCps\Idmt\Model\TypeUsage;

class CppOperation extends EOperation implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $publicMethods = CodeView::at("class.methods.public");

        $returnType = $this->getReturnTypeString();

        // IDML description comment
        $publicMethods->addCommentLine($this->generateText(true));

        $publicMethods->addMethod($this->getName())->setReturn("virtual {$returnType}");
    }

    private function getReturnTypeString(): string
    {
        if ($this->getReturnKind() == DataKind::None || is_null($this->getType())) {
            return "void";
        }

        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        return $classifier->getTypeString($this->getCardinality(), TypeUsage::Return);
    }
}
