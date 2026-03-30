<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Code\Core\TextBlock;
use ItiCps\Idmt\Contracts\CodeClassifierInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\CardinalityKind;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\ElementCardinality;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ParameterDirection;
use ItiCps\Idmt\Model\ReferenceRelationship;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Model\TypeUsage;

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

        // Cleanup method
        $this->generateCleanup();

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

        // IDML description comment
        $decls = $fileCode->at("decls");
        $decls->addCommentBlock($this->generateText(false), true);

        // Namespace and class
        $nsCode = $decls->addNamespace(CppHelper::getNamespace($this->getPackage()));

        $superclasses = $superName ? [$superName] : [];
        $classCode = $nsCode->addClass($typeName, $superclasses);
        CodeView::link($classCode, "class");

        // Link source defs for implementations
        CodeView::link($srcFile->at("defs"), "impl");
    }

    private function generateConstructor(): void
    {
        $typeName = CppHelper::getClassName($this);
        $ptrType = CppHelper::getPtrType($typeName);
        $superClass = $this->getSuperType()
            ? CppHelper::getClassName($this->getParentClass())
            : "";

        // --- Header declarations ---
        $publicMethods = CodeView::at("class.methods.public");
        $protectedMethods = CodeView::at("class.methods.protected");

        // Public: destructor, getSharedThis, create
        $publicMethods->addCommentBlock("Virtual destructor", true);
        $publicMethods->addMethod("~{$typeName}")->setReturn("virtual");

        $publicMethods->addCommentBlock("Returns a shared pointer to this object", true);
        $publicMethods->addMethod("getSharedThis")->setReturn("{$ptrType}");

        if (!$this->isAbstract()) {
            $publicMethods->addCommentBlock("Creates a shared object of type #{$typeName}", true);
            $publicMethods->addMethod("create")->setReturn("static {$ptrType}");
        }

        // Protected: constructor
        $protectedMethods->addCommentBlock("Internal constructor. Use #{$typeName}::create", true);
        $protectedMethods->addMethod($typeName);

        // --- Source implementations ---
        $impl = CodeView::at("impl");

        // Constructor
        $impl->addCommentBlock("Internal constructor", true);
        $ctor = $impl->addMethod("{$typeName}::{$typeName}", true);
        $ctor->setReturn("");
        if (!empty($superClass)) {
            $ctor->addSentence("{$superClass}::{$superClass}()");
        }

        // Initialization code placeholder
        /** @var TextBlock $initCode */
        $initCode = $ctor->addTextBlock();
        $initCode->setConditionalHeader(true);
        $initHeader = $initCode->getHeader();
        $initHeader->addEmptyLine();
        $initHeader->addCommentLine("Initialization code");
        CodeView::link($initCode, "init-code");

        // Destructor
        $impl->addCommentBlock("Empty destructor", true);
        $dtor = $impl->addMethod("{$typeName}::~{$typeName}", true);
        $dtor->setReturn("");

        // getSharedThis
        $impl->addCommentBlock("Returns a shared pointer to this object", true);
        $method = $impl->addMethod("{$typeName}::getSharedThis", true);
        $method->setReturn($ptrType);
        $method->addSentence("return std::dynamic_pointer_cast<{$typeName}>(shared_from_this())");

        // create
        if (!$this->isAbstract()) {
            $impl->addCommentBlock("Creates a shared object of type #{$typeName}", true);
            $method = $impl->addMethod("{$typeName}::create", true);
            $method->setReturn($ptrType);
            $method->addSentence("{$ptrType} elem = std::shared_ptr<{$typeName}>(new {$typeName}())");
            $method->addSentence("return elem");
        }
    }

    private function generateCleanup(): void
    {
        $typeName = CppHelper::getClassName($this);
        $superClass = $this->getSuperType()
            ? CppHelper::getClassName($this->getParentClass())
            : "";

        // Collect references by relationship kind
        $containmentRefs = [];
        $ownerRefs = [];
        $normalRefs = [];
        foreach ($this->getReferences() as $reference) {
            if ($reference->isDerived() || $reference->isRefinement()) {
                continue;
            }
            match ($reference->getRelationKind()) {
                ReferenceRelationship::Containment => $containmentRefs[] = $reference,
                ReferenceRelationship::Owner => $ownerRefs[] = $reference,
                default => $normalRefs[] = $reference,
            };
        }

        if (empty($containmentRefs) && empty($ownerRefs) && empty($normalRefs) && empty($superClass)) {
            return;
        }

        // Header declaration
        $publicMethods = CodeView::at("class.methods.public");
        $publicMethods->addCommentBlock("Remove internal references recursively\nObjects are useless after this method has been invoked", true);
        $publicMethods->addMethod("cleanup")->setReturn("virtual void");

        // Source implementation
        $impl = CodeView::at("impl");
        $impl->addCommentBlock("Remove internal references recursively", true);
        $method = $impl->addMethod("{$typeName}::cleanup", true);
        $method->setReturn("void");

        if (!empty($superClass)) {
            $method->addSentence("{$superClass}::cleanup()");
            $method->addEmptyLine();
        }

        // Containment: cleanup recursively
        foreach ($containmentRefs as $reference) {
            $memberName = CppHelper::getMemberName($reference);
            $method->addCommentLine("Cleanup {$reference->generateText()}");
            $this->addCleanupBlock($method, $reference, "elem->cleanup()");
        }

        // Owner: unlink target
        foreach ($ownerRefs as $reference) {
            $memberName = CppHelper::getMemberName($reference);
            $target = $reference->getTarget();

            if (!empty($target)) {
                $counterpart = $reference->getTypeClass()->findReference($target);
                $unsetMethod = CppHelper::getMethodName("unset", $counterpart);

                $method->addCommentLine("Unlink {$reference->generateText()}");
                $this->addCleanupBlock($method, $reference, "elem->{$unsetMethod}()");
            } else {
                $method->addCommentLine("Release {$reference->generateText()}");
                $this->addNullify($method, $reference);
                $method->addEmptyLine();
            }
        }

        // Normal: just nullify
        if (!empty($normalRefs)) {
            $method->addCommentLine("Release normal references");
            foreach ($normalRefs as $reference) {
                $this->addNullify($method, $reference);
            }
        }
    }

    private function addCleanupBlock($method, CppReference $reference, string $action): void
    {
        $memberName = CppHelper::getMemberName($reference);

        if ($reference->getCardinality()->getKind() == CardinalityKind::Single) {
            $ifCode = $method->addIf($memberName);
            $ifCode->addSentence("{$memberName}->" . substr($action, strlen("elem->")));
            $ifCode->addSentence("{$memberName} = nullptr");
        } else {
            $forCode = $method->addForEach("& elem", "auto", $memberName);
            $forCode->addSentence($action);
            $method->addSentence("{$memberName}.clear()");
        }

        $method->addEmptyLine();
    }

    private function addNullify($method, CppReference $reference): void
    {
        $memberName = CppHelper::getMemberName($reference);

        if ($reference->getCardinality()->getKind() == CardinalityKind::Single) {
            $method->addSentence("{$memberName} = nullptr");
        } else {
            $method->addSentence("{$memberName}.clear()");
        }
    }

    private function generateUserCode(): void
    {
        $typeName = CppHelper::getClassName($this);
        $templateName = "{$typeName}Operations";

        $fileCode = CodeView::at("src")->addCfile($templateName, "cpp");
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
