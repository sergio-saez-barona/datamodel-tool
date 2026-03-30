<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\DataKind;
use ItiCps\Idmt\Model\EOperation;
use ItiCps\Idmt\Model\TypeUsage;

class AdaOperation extends EOperation implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $spec = CodeView::at("spec-public");

        // IDML description comment
        $spec->addCommentLine($this->generateText(true));

        $returnType = $this->getReturnTypeString();

        if (empty($returnType)) {
            // Procedure
            $procDecl = $spec->addProcedure($this->getName());
            $this->addSelfParameter($procDecl);
            $this->addParameters($procDecl);
        } else {
            // Function
            $funcDecl = $spec->addFunction($this->getName());
            $funcDecl->setReturn($returnType);
            $this->addSelfParameter($funcDecl);
            $this->addParameters($funcDecl);
        }
    }

    private function addSelfParameter($subprogram): void
    {
        // In Ada, tagged type operations need a Self parameter
        $container = $this->getContainer();
        if ($container instanceof \ItiCps\Idmt\Model\EClassType) {
            $typeName = AdaHelper::getTypeName($container);
            $subprogram->addParameter("Self", "{$typeName}'Class", "in out");
        }
    }

    private function addParameters($subprogram): void
    {
        foreach ($this->getParameters() as $parameter) {
            /** @var CodeClassifierInterface $classifier */
            $classifier = $parameter->getType()->getClassifier();
            $paramType = $classifier->getTypeString(
                $parameter->getCardinality(),
                TypeUsage::Parameter,
                $parameter->getDirection()
            );
            $subprogram->addParameter($parameter->getName(), $paramType);
        }
    }

    private function getReturnTypeString(): string
    {
        if ($this->getReturnKind() == DataKind::None || is_null($this->getType())) {
            return "";
        }

        /** @var CodeClassifierInterface $classifier */
        $classifier = $this->getType()->getClassifier();
        return $classifier->getTypeString($this->getCardinality(), TypeUsage::Return);
    }
}
