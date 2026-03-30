<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EInterfaceType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

class CppInterfaceType extends EInterfaceType implements CodeClassifierInterface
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

        $typeName = $this->getName();
        $packageHeader = CppHelper::getPackageHeaderName($this->getPackage()) . ".hpp";

        $fileCode = CodeView::at("include")->addHfile($typeName, "hpp");

        $includes = $fileCode->at("includes");
        $includes->addInclude("memory", true);
        $includes->addInclude("string", true);
        $includes->addEmptyLine();
        $includes->addInclude($packageHeader);

        if ($this->getSuperType()) {
            $includes->addInclude($this->getSuperType()->getName() . ".hpp");
        }

        $decls = $fileCode->at("decls");
        $decls->addCommentBlock($this->generateText(false), true);

        $nsCode = $decls->addNamespace(CppHelper::getNamespace($this->getPackage()));

        $superclasses = [];
        if ($this->getSuperType()) {
            $superclasses[] = $this->getSuperType()->getName();
        }

        $classCode = $nsCode->addClass($typeName, $superclasses);

        // Public pure virtual methods
        $publicMethods = $classCode->at("methods.public");

        $publicMethods->addCommentBlock("Virtual destructor", true);
        $publicMethods->addMethod("~{$typeName}")->setReturn("virtual");

        foreach ($this->getOperations() as $operation) {
            /** @var CppOperation $operation */
            $operation->generateHeaderDeclaration($publicMethods);
        }
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $ptrType = CppHelper::getPtrType($this->getName());

        if ($cardinality instanceof SingleCardinality) {
            if ($use == TypeUsage::Parameter) {
                return "const {$ptrType} &";
            }
            return $ptrType;
        }

        return "std::vector<{$ptrType}>";
    }

    function getDefaultValue(): string
    {
        return "nullptr";
    }
}
