<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\DataModel\Model\TypeUsage;

class CppClassType extends EClassType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Create the files and places
        $this->generateTypeCode();

        // Constructor, destructor, create, etc.
        $this->generateConstructor();

        // Initialization code (attribute inits, reference inits)
        $this->generateInitializationCode();

        // User code template (Operations file)
        if ($this->hasUserCode()) {
            $this->generateUserCode();
        }

        // Let each member generate its own code
        /** @var CppAttribute $attribute */
        foreach ($this->getAttributes() as $attribute) {
            $attribute->generateCode();
        }

        /** @var CppReference $reference */
        foreach ($this->getReferences() as $reference) {
            $reference->generateCode();
        }

        /** @var CppOperation $operation */
        foreach ($this->getOperations() as $operation) {
            $operation->generateCode();
        }
    }

    private function generateTypeCode(): void
    {
        $typeName = CppHelper::getClassName($this);
        $ptrType = CppHelper::getPtrType($typeName);
        $superName = $this->getSuperType() ? CppHelper::getClassName($this->getParentClass()) : null;

        // --- Header file (.hpp) ---
        $fileCode = CodeView::at("include")->addHfile($typeName, "hpp");
        CodeView::link($fileCode, "file");

        // --- Source file (.cpp) ---
        $srcFile = CodeView::at("src")->addCfile($typeName, "cpp");
        CodeView::link($srcFile, "source");

        // Generate all includes and using namespace
        CppHelper::generateImports(
            $this,
            $fileCode->at("includes"),
            $srcFile->at("includes"),
            $srcFile->at("defs"),
            $superName,
            ["memory", "string", "vector", "map"],
            $fileCode->at("decls")
        );

        if ($this->getFullName() == Std::EClass) {
            $srcFile->at("includes")->addInclude("cstdio", true);
            $srcFile->at("includes")->addInclude("cstdint", true);
        }
        // CDML description comment
        $decls = $fileCode->at("decls");
        $decls->addCommentBlock($this->generateText(false), true);

        // Namespace and class
        $nsCode = $decls->addNamespace(CppHelper::getNamespace($this->getPackage()));

        $superclasses = $superName ? [$superName] : ["std::enable_shared_from_this<{$typeName}>"];
        foreach ($this->getInterfaces() as $interface) {
            $superclasses[] = "public " . $interface->getName();
        }
        $classCode = $nsCode->addClass($typeName, $superclasses);
        CodeView::link($classCode, "class");

        // eType constant for serializable types
        if ($this->isSerializable()) {
            $constants = $classCode->at("constants");
            $constants->addText("static const std::string eType;");
        }

        // Link source defs for implementations
        CodeView::link($srcFile->at("defs"), "impl");
    }

    /**
     * The constructor of a serializable class receives the eType and passes it to its parent class. The
     * root of the serializable classes (EClass) stores it
     */
    private function hasETypeParameter(): bool
    {
        return $this->isSerializable() || $this->getFullName() == Std::EClass;
    }

    private function generateConstructor(): void
    {
        $typeName = CppHelper::getClassName($this);
        $ptrType = CppHelper::getPtrType($typeName);
        $superClass = $this->getSuperType()
            ? CppHelper::getClassName($this->getParentClass())
            : "";
        $withEType = $this->hasETypeParameter();
        // --- Header declarations ---
        $publicMethods = CodeView::at("class.methods.public");
        $protectedMethods = CodeView::at("class.methods.protected");
        // Public: destructor, getSharedThis, create
        $publicMethods->addCommentBlock("Virtual destructor", true);
        $publicMethods->addMethod("~{$typeName}")->setReturn("virtual");
        $publicMethods->addCommentBlock("Returns a shared pointer to this object", true);
        $publicMethods->addMethod("getSharedThis")->setReturn("{$ptrType}");
        if ($this->isSingleton()) {
            $publicMethods->addCommentBlock("Returns the only instance of #{$typeName}", true);
            $publicMethods->addMethod("getInstance")->setReturn("static {$ptrType}");
        } elseif (!$this->isAbstract()) {
            $publicMethods->addCommentBlock("Creates a shared object of type #{$typeName}", true);
            $publicMethods->addMethod("create")->setReturn("static {$ptrType}");
        }
        // Protected: constructor
        $protectedMethods->addCommentBlock("Internal constructor. Use #{$typeName}::" .
            ($this->isSingleton() ? "getInstance" : "create"), true);
        $declCtor = $protectedMethods->addMethod($typeName)->setReturn("");
        if ($withEType) {
            $declCtor->addParameter(Std::EType, "const std::string &");
        }
        // --- Source implementations ---
        $impl = CodeView::at("impl");
        // eType constant definition for serializable types
        if ($this->isSerializable()) {
            $impl->addText("const std::string {$typeName}::eType = \"{$this->getClassifierEType()}\";");
            $impl->addEmptyLine();
        }
        // Constructor
        $impl->addCommentBlock("Internal constructor", true);
        $ctor = $impl->addMethod("{$typeName}::{$typeName}", true);
        $ctor->setReturn("");
        if ($withEType) {
            $ctor->addParameter(Std::EType, "const std::string &");
        }
        if (!empty($superClass)) {
            $ctor->setSuffix(": {$superClass}(" . ($withEType ? Std::EType : "") . ")");
        }
        if ($this->getFullName() == Std::EClass) {
            $ctor->addSentence("setEType(" . Std::EType . ")");
            // Identifier of the object: hash of a counter, as in the PHP library
            $ctor->addSentence("static std::uint64_t counter = 0");
            $ctor->addSentence("std::uint64_t hash = ++counter * 0x9E3779B97F4A7C15ULL");
            $ctor->addSentence("hash = (hash ^ (hash >> 30)) * 0xBF58476D1CE4E5B9ULL");
            $ctor->addSentence("hash = (hash ^ (hash >> 27)) * 0x94D049BB133111EBULL");
            $ctor->addSentence("hash ^= hash >> 31");
            $ctor->addSentence("char buffer[17]");
            $ctor->addSentence("std::snprintf(buffer, sizeof(buffer), \"%012llx\", static_cast<unsigned long long>(hash & 0xFFFFFFFFFFFFULL))");
            $ctor->addSentence("setEId(buffer)");
        }
        // Initialization code placeholder
        /** @var TextBlock $initCode */
        $initCode = $ctor->addTextBlock();
        $initCode->setConditionalHeader(true);
        $initHeader = $initCode->getHeader();
        $initHeader->addEmptyLine();
        $initHeader->addCommentLine("Initialization code");
        CodeView::link($initCode, "init-code");
        // Destructor: releases all references via unset methods
        $impl->addCommentBlock("Destructor: releases internal references", true);
        $dtor = $impl->addMethod("{$typeName}::~{$typeName}", true);
        $dtor->setReturn("");
        foreach ($this->getReferences() as $reference) {
            if ($reference->isDerived() || $reference->isRefinement()) {
                continue;
            }
            $unsetMethod = CppHelper::getMethodName("unset", $reference);
            $dtor->addSentence("{$unsetMethod}()");
        }
        // getSharedThis
        $impl->addCommentBlock("Returns a shared pointer to this object", true);
        $method = $impl->addMethod("{$typeName}::getSharedThis", true);
        $method->setReturn($ptrType);
        $method->addSentence("return std::dynamic_pointer_cast<{$typeName}>(shared_from_this())");
        $eTypeArgument = $withEType ? Std::EType : "";
        if ($this->isSingleton()) {
            $impl->addCommentBlock("Returns the only instance of #{$typeName}", true);
            $method = $impl->addMethod("{$typeName}::getInstance", true);
            $method->setReturn($ptrType);
            $method->addSentence("static {$ptrType} instance = {$ptrType}(new {$typeName}({$eTypeArgument}))");
            $method->addSentence("return instance");
        } elseif (!$this->isAbstract()) {
            $impl->addCommentBlock("Creates a shared object of type #{$typeName}", true);
            $method = $impl->addMethod("{$typeName}::create", true);
            $method->setReturn($ptrType);
            $method->addSentence("return {$ptrType}(new {$typeName}({$eTypeArgument}))");
        }
    }

    private function generateInitializationCode(): void
    {
        // Attribute initialization
        if (!empty($this->getAttributeInits())) {
            foreach ($this->getAttributeInits() as $attributeInit) {
                $attributeInit->generateCode();
            }
        }

        // Reference inline initialization
        foreach ($this->getReferences() as $reference) {
            if (!is_null($reference->getInitValue())) {
                $initCode = CodeView::at("init-code");
                $inlineValue = $reference->getInitValue()->getExpression();
                $inlineValue->generateCode($initCode, "this", $reference);
            }
        }

        // Reference initialization
        if (!empty($this->getReferenceInits())) {
            foreach ($this->getReferenceInits() as $referenceInit) {
                $referenceInit->generateCode();
            }
        }
    }

    private function generateUserCode(): void
    {
        $typeName = CppHelper::getClassName($this);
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

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        $typeName = CppHelper::getClassName($this);
        $ptrType = CppHelper::getPtrType($typeName);

        if ($cardinality instanceof SingleCardinality) {
            if ($use == TypeUsage::Parameter) {
                return "const {$ptrType} &";
            }
            return $ptrType;
        }

        if ($cardinality instanceof MapCardinality) {
            return "std::map<std::string,{$ptrType}>";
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
