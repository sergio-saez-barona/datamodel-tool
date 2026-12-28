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
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\PhpFastCode\Facades\CodeFactory;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;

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
        // An interface has no source file: the includes of the implementation are discarded
        CppHelper::generateImports(
            $this,
            $fileCode->at("includes"),
            CodeFactory::createTextBlock(),
            CodeFactory::createTextBlock(),
            null,
            ["memory", "string", "vector", "map"],
            $fileCode->at("decls")
        );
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
        $publicMethods->addMethod("~{$typeName}")->setReturn("virtual")->setSuffix("= default");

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

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "";
        }
        return "nullptr";
    }
}
