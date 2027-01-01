<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;

class CppRecordType extends ERecordType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $this->generateTypeCode();

        // User code template (Operations file)
        if ($this->hasUserCode()) {
            $this->generateUserCode();
        }

        /** @var CppAttribute $attribute */
        foreach ($this->getAttributes() as $attribute) {
            $attribute->generateCode();
        }

        /** @var CppOperation $operation */
        foreach ($this->getOperations() as $operation) {
            $operation->generateCode();
        }
    }

    private function generateUserCode(): void
    {
        $typeName = CppHelper::getRecordTypeName($this);
        $templateName = "{$typeName}Operations";

        $fileCode = CodeView::at("src")->addCfile($templateName, "cpp", "", true, false);
        CodeView::link($fileCode, "template");

        $templateIncludes = $fileCode->at("includes");
        $templateIncludes->addInclude("{$typeName}.hpp");

        $defs = $fileCode->at("defs");
        $defs->addText("using namespace " . CppHelper::getNamespace($this->getPackage()) . ";");
        $defs->addEmptyLine();
        CodeView::link($defs, "template-code");
    }
    private function generateTypeCode(): void
    {
        $typeName = CppHelper::getRecordTypeName($this);

        // --- Header file ---
        $fileCode = CodeView::at("include")->addHfile($typeName, "hpp");
        CodeView::link($fileCode, "file");

        // --- Source file ---
        $srcFile = CodeView::at("src")->addCfile($typeName, "cpp");
        CodeView::link($srcFile, "source");

        // Generate all includes and using namespace
        CppHelper::generateImports(
            $this,
            $fileCode->at("includes"),
            $srcFile->at("includes"),
            $srcFile->at("defs"),
            null,
            ["string", "vector"],
            $fileCode->at("decls")
        );

        $decls = $fileCode->at("decls");
        $decls->addCommentBlock($this->generateText(false), true);

        $nsCode = $decls->addNamespace(CppHelper::getNamespace($this->getPackage()));
        $classCode = $nsCode->addClass($typeName);
        CodeView::link($classCode, "class");

        // Public: create
        $publicMethods = $classCode->at("methods.public");
        $publicMethods->addCommentBlock("Creates a #{$typeName}", true);
        $publicMethods->addMethod("create")->setReturn("static {$typeName}");

        // Link source defs for implementations
        CodeView::link($srcFile->at("defs"), "impl");

        // create implementation
        $impl = CodeView::at("impl");
        $method = $impl->addMethod("{$typeName}::create", true);
        $method->setReturn($typeName);
        $method->addSentence("return {$typeName}()");
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $typeName = CppHelper::getRecordTypeName($this);

        if ($cardinality instanceof SingleCardinality) {
            if ($use == TypeUsage::Parameter) {
                return "const {$typeName} &";
            }
            return $typeName;
        }

        return "std::vector<{$typeName}>";
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        return "";
    }
}
