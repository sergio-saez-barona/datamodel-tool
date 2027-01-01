<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Php\PhpInterface;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\TypeUsage;

class PhpInterfaceType extends EInterfaceType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Virtual interfaces are not generated
        if ($this->isVirtual()) {
            return;
        }

        $this->generateTypeCode();

        // Interface operations are all abstract by definition
        /** @var PhpOperation $operation */
        foreach ($this->getOperations() as $operation) {
            $operation->setAbstract(true);
            $operation->generateCode();
        }
    }

    private function generateTypeCode(): void
    {
        $typeName = $this->getName();
        $namespace = PhpHelper::getNamespace($this->getPackage());

        $fileCode = CodeView::at("root")->addFile($typeName, $namespace);
        CodeView::link($fileCode, "file");

        // CDML description comment
        $fileCode->addCommentBlock($this->generateText(false), true);

        /** @var PhpInterface $interfaceCode */
        $interfaceCode = $fileCode->addInterface($typeName);
        CodeView::link($interfaceCode, "class");

        // Inheritance
        if ($this->getSuperType()) {
            $interfaceCode->setSuperInterface($this->getSuperType()->getName());
        }
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        return $this->getName();
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "[]";
        }
        return "null";
    }

}
