<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EOperation;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Support\Std;

class PhpOperation extends EOperation implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        /** @var TextBlock $traitcode */
        if ($this->isAbstract()) {
            $methods = CodeView::at("class.methods");
        } else {
            $methods = CodeView::at("trait.methods");
        }

        // CDML description comment
        $methods->addCommentLine($this->generateText(true));

        $methodCode = $methods->addMethod($this->getName());
        $methodCode->setVisibility("public");
        $methodCode->setStatic($this->isStatic());

        $returnType = $this->getType();
        if (!is_null($returnType)) {
            /** @var CodeClassifierInterface $classifier */
            $classifier = $this->getType()->getClassifier();
            $returnType = $classifier->getTypeString($this->getCardinality(), TypeUsage::Return);
            $methodCode->setReturn($returnType);
        } else {
            $methodCode->setReturn("void");
        }

        foreach ($this->getParameters() as $parameter) {
            $classifier = $parameter->getType()->getClassifier();
            $paramType = $classifier->getTypeString($parameter->getCardinality(), TypeUsage::Parameter,
                $parameter->getDirection());
            $parameterCode = $methodCode->addParameter($parameter->getName(), $paramType);
            if ($parameter->getDefaultValue() !== null) {
                $parameterCode->setValue($parameter->getDefaultValue()->getValue(), $classifier->getClassifierEType() == Std::EString);
            }
        }

        if ($this->isAbstract()) {
            $methodCode->setAbstract(true);
        } else {
            $methodCode->addCommentLine("TODO: To be implemented");
        }
    }
}
