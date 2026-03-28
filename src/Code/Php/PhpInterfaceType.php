<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Php\PhpInterface;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EInterfaceType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\TypeUsage;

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

        // IDML description comment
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

    function getDefaultValue(): string
    {
        return "null";
    }

}
