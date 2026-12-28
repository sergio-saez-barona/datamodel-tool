<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\DataKind;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\EOperation;
use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Support\Std;

class CppOperation extends EOperation implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Header declaration (always)
        $this->generateHeaderDeclaration(CodeView::at("class.methods.public"));
        // Template implementation (non-abstract only)
        if (!$this->isAbstract()) {
            $className = $this->getContainer()->getName();
            $returnType = $this->getReturnTypeString();
            $templateCode = CodeView::at("template-code");
            $templateCode->addCommentBlock("Operation {$this->getName()}", true);
            $implMethod = $templateCode->addMethod("{$className}::{$this->getName()}", true);
            $implMethod->setReturn($returnType);
            // No default values in implementation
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
            if ($returnType !== "void") {
                $implMethod->addSentence("return {}");
            }
        }
    }

    /**
     * Declaration of the operation in the header: virtual (pure virtual if it is abstract or belongs
     * to an interface) or static
     */
    public function generateHeaderDeclaration(Node $place): void
    {
        $returnType = $this->getReturnTypeString();
        $pure = $this->isAbstract() || $this->getContainer() instanceof EInterfaceType;
        $place->addCommentLine($this->generateText(true));
        $prefix = $this->isStatic() ? "static" : "virtual";
        $declMethod = $place->addMethod($this->getName())->setReturn("{$prefix} {$returnType}");
        if ($pure && !$this->isStatic()) {
            $declMethod->setSuffix("= 0");
        }
        foreach ($this->getParameters() as $parameter) {
            /** @var CodeClassifierInterface $classifier */
            $classifier = $parameter->getType()->getClassifier();
            $paramType = $classifier->getTypeString(
                $parameter->getCardinality(),
                TypeUsage::Parameter,
                $parameter->getDirection()
            );
            $paramCode = $declMethod->addParameter($parameter->getName(), $paramType);
            if ($parameter->getDefaultValue() !== null) {
                $paramCode->setDefaultValue($parameter->getDefaultValue()->getValue(),
                    $classifier->getFullName() == Std::EString);
            }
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
