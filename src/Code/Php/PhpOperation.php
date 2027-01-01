<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\PhpFastCode\Php\PhpInterface;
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

        // Interface methods have no body and are not declared abstract (PHP rejects it)
        $inInterface = CodeView::at("class") instanceof PhpInterface;
        $methodCode = $methods->addMethod($this->getName(), !$inInterface);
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

        if ($inInterface) {
            // No body, no abstract keyword
        } elseif ($this->isAbstract()) {
            $methodCode->setAbstract(true);
        } else {
            $methodCode->addCommentLine("TODO: To be implemented");
        }
    }
}
