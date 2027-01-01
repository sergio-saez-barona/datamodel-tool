<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\DataKind;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EOperation;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\AppSupport\Utilities\Str;

class AdaOperation extends EOperation implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $spec = CodeView::at("spec-public");
        $returnType = $this->getReturnTypeString();
        $opName = AdaHelper::getOperationName($this);

        // CDML description comment
        $spec->addCommentLine($this->generateText(true));

        // Spec declaration
        if (empty($returnType)) {
            if ($this->isAbstract()) {
                $specDecl = new AdaAbstractProcedure($opName);
                $spec->appendContents($specDecl);
            } else {
                $specDecl = $spec->addProcedure($opName);
            }
        } else {
            $specDecl = $spec->addFunction($opName);
            $specDecl->setReturn($returnType . ($this->isAbstract() ? " is abstract" : ""));
        }
        $this->addSelfParameter($specDecl);
        $this->addParameters($specDecl, true);

        // Non-abstract: separate stub in body + implementation in template
        if (!$this->isAbstract()) {
            $this->generateSeparateStub($opName, $returnType);
            $this->generateTemplateImplementation($opName, $returnType);
        }
    }

    private function generateSeparateStub(string $opName, string $returnType): void
    {
        $body = CodeView::at("body");

        if (empty($returnType)) {
            $stub = $body->addProcedure($opName);
        } else {
            $stub = $body->addFunction($opName);
            $stub->setReturn($returnType);
        }
        $stub->setSeparate(true);
        $this->addSelfParameter($stub);
        $this->addParameters($stub, true);
    }

    private function generateTemplateImplementation(string $opName, string $returnType): void
    {
        $template = AdaHelper::addSeparateFile($this->getContainerPackageName(), $opName);
        $packageName = $this->getContainerPackageName();

        $template->addText("separate ({$packageName})");
        $template->addCommentLine($this->generateText(true));

        if (empty($returnType)) {
            $impl = $template->addProcedure($opName, true);
        } else {
            $impl = $template->addFunction($opName, true);
            $impl->setReturn($returnType);
        }
        $this->addSelfParameter($impl);
        $this->addParameters($impl);

        $impl->addCommentLine("TODO: To be implemented");
        // A function without a return statement is not valid Ada
        $impl->addSentence(empty($returnType) ? "null" : "return (raise Program_Error with \"To be implemented\")");
    }

    private function getContainerPackageName(): string
    {
        $container = $this->getContainer();
        $parentPackageName = AdaHelper::getPackageName($container->getPackage());

        if ($container instanceof EClassType && !AdaHelper::isSplitPackages()) {
            return $parentPackageName;
        }

        return $parentPackageName . "." . Str::pascal($container->getName());
    }

    private function addSelfParameter($subprogram): void
    {
        $container = $this->getContainer();
        if ($container instanceof EClassType) {
            $typeName = AdaHelper::getTypeName($container);
            $subprogram->addParameter("Self", $typeName, "in out");
        }
    }

    private function addParameters($subprogram, bool $withDefaults = false): void
    {
        foreach ($this->getParameters() as $parameter) {
            /** @var CodeClassifierInterface $classifier */
            $classifier = $parameter->getType()->getClassifier();
            $paramType = $classifier->getTypeString(
                $parameter->getCardinality(),
                TypeUsage::Parameter,
                $parameter->getDirection()
            );

            $paramName = AdaHelper::getParameterName($parameter);
            $paramCode = $subprogram->addParameter($paramName, $paramType);
            if ($withDefaults && $parameter->getDefaultValue() !== null) {
                $paramCode->setDefaultValue($parameter->getDefaultValue()->getValue(),
                    $classifier->getFullName() == Std::EString);
            }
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
