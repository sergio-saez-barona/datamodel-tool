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
        // Header declaration (always)
        $publicMethods = CodeView::at("class.methods.public");
        $returnType = $this->getReturnTypeString();

        $publicMethods->addCommentLine($this->generateText(true));
        $declMethod = $publicMethods->addMethod($this->getName())->setReturn("virtual {$returnType}");

        foreach ($this->getParameters() as $parameter) {
            /** @var CodeClassifierInterface $classifier */
            $classifier = $parameter->getType()->getClassifier();
            $paramType = $classifier->getTypeString(
                $parameter->getCardinality(),
                TypeUsage::Parameter,
                $parameter->getDirection()
            );
            $declMethod->addParameter($parameter->getName(), $paramType);
        }

        // Template implementation (non-abstract only)
        if (!$this->isAbstract()) {
            $className = $this->getContainer()->getName();
            $templateCode = CodeView::at("template-code");

            $templateCode->addCommentBlock("Operation {$this->getName()}", true);
            $implMethod = $templateCode->addMethod("{$className}::{$this->getName()}", true);
            $implMethod->setReturn($returnType);

            foreach ($this->getParameters() as $parameter) {
                /** @var CodeClassifierInterface $classifier */
                $classifier = $parameter->getType()->getClassifier();
                $paramType = $classifier->getTypeString(
                    $parameter->getCardinality(),
                    TypeUsage::Parameter,
                    $parameter->getDirection()
                );
                $implMethod->addParameter($parameter->getName(), $paramType);
            }

            $implMethod->addCommentLine("TODO: To be implemented");
        }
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
