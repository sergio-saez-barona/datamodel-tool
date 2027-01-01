<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;
use Ssaezba\DataModel\Model\ClassifierKind;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\AppSupport\Support\Facades\Log;

class CppPackage extends EPackage implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating C++ code for package '{$this->getFullName()}' ...");

        // Create include/ and src/ directories
        $root = CodeView::at("root");

        $includeDir = $root->getPlace("include", true);
        if (is_null($includeDir)) {
            $includeDir = $root->addDirectory("include");
        }
        CodeView::link($includeDir, "include");

        $srcDir = $root->getPlace("src", true);
        if (is_null($srcDir)) {
            $srcDir = $root->addDirectory("src");
        }
        CodeView::link($srcDir, "src");

        // Generate the package header with forward declarations and smart pointer typedefs
        $this->generatePackageHeader();

        // Generate code for each type
        foreach ($this->getTypes() as $type) {
            /** @var CodeEntityInterface $type */
            $type->generateCode();
        }
        // Factory of the serializable classes of the package
        if (!$this->isTransient() && !empty(self::getCreatableClasses($this))) {
            $this->generateFactory();
        }
    }

    /**
     * Serializable classes that the factory of the package can create
     *
     * @return EClassType[]
     */
    public static function getCreatableClasses(EPackage $package): array
    {
        $classes = [];
        foreach ($package->getTypes() as $type) {
            if ($type instanceof EClassType && $type->isSerializable() && !$type->isAbstract() && !$type->isSingleton()) {
                $classes[] = $type;
            }
        }
        return $classes;
    }

    /**
     * <Pkg>Factory: creates the objects of the package by type name (used by EFactoryRegistry when an object
     * is read). It registers itself in EFactoryRegistry when the program starts
     */
    private function generateFactory(): void
    {
        $factoryName = $this->getName() . "Factory";
        $namespace = CppHelper::getNamespace($this);
        // Header
        $fileCode = CodeView::at("include")->addHfile($factoryName, "hpp");
        $includes = $fileCode->at("includes");
        $includes->addInclude("string", true);
        $includes->addEmptyLine();
        $includes->addInclude(CppHelper::getPackageHeaderName($this) . ".hpp");
        $includes->addInclude("ECoreEPackage.hpp");
        $includes->addInclude("EPackageFactory.hpp");
        $decls = $fileCode->at("decls");
        $decls->addCommentBlock("Factory of the objects of package {$this->getFullName()}", true);
        $nsCode = $decls->addNamespace($namespace);
        $classCode = $nsCode->addClass($factoryName, ["ECore::EPackageFactory"]);
        $public = $classCode->at("methods.public");
        $public->addMethod($factoryName)->setReturn("");
        $public->addCommentBlock("Creates an object of the package from the name of its type", true);
        $create = $public->addMethod("create")->setReturn("ECore::EClass_Ptr")->setSuffix("override");
        $create->addParameter("typeName", "const std::string &");
        $create->addParameter("eId", "const std::string &");
        // Source
        $srcFile = CodeView::at("src")->addCfile($factoryName, "cpp");
        $srcIncludes = $srcFile->at("includes");
        $srcIncludes->addInclude("stdexcept", true);
        $srcIncludes->addEmptyLine();
        $srcIncludes->addInclude("{$factoryName}.hpp");
        $srcIncludes->addInclude("EFactoryRegistry.hpp");
        foreach (self::getCreatableClasses($this) as $class) {
            $srcIncludes->addInclude(CppHelper::getClassName($class) . ".hpp");
        }
        $defs = $srcFile->at("defs");
        $defs->addText("using namespace {$namespace};");
        $defs->addEmptyLine();
        $ctor = $defs->addMethod("{$factoryName}::{$factoryName}", true)->setReturn("");
        $ctor->addSentence("setPrefix(\"{$this->getFullName()}\")");
        $defs->addCommentBlock("Creates an object of the package from the name of its type", true);
        $method = $defs->addMethod("{$factoryName}::create", true)->setReturn("ECore::EClass_Ptr");
        $method->addParameter("typeName", "const std::string &");
        $method->addParameter("eId", "const std::string &");
        $method->addSentence("ECore::EClass_Ptr object");
        $first = true;
        foreach (self::getCreatableClasses($this) as $class) {
            $className = CppHelper::getClassName($class);
            $method->addText(($first ? "if" : "} else if") . " (typeName == \"{$className}\") {");
            $method->addTab();
            $method->addSentence("object = {$className}::create()");
            $method->addUntab();
            $first = false;
        }
        $method->addText("} else {");
        $method->addTab();
        $method->addSentence("throw std::runtime_error(\"Unknown type: \" + typeName + \" in package {$this->getFullName()}\")");
        $method->addUntab();
        $method->addText("}");
        $method->addSentence("object->setEId(eId)");
        $method->addSentence("return object");
        $defs->addEmptyLine();
        $defs->addCommentLine("Registers the factory when the program starts (the registry does not own its factories)");
        $defs->addText("static const ECore::EPackageFactory_Ptr factory = [] {");
        $defs->addTab();
        $defs->addSentence("auto created = std::make_shared<{$factoryName}>()");
        $defs->addSentence("ECore::EFactoryRegistry::getInstance()->addToFactories(created, \"\")");
        $defs->addSentence("return created");
        $defs->addUntab();
        $defs->addText("}();");
    }

    private function generatePackageHeader(): void
    {
        $packageName = CppHelper::getPackageHeaderName($this);

        $fileCode = CodeView::at("include")->addHfile($packageName, "hpp");
        CodeView::link($fileCode, "package-header");

        // Includes
        $includes = $fileCode->at("includes");
        $includes->addText("#include <cstdint>");
        $includes->addText("#include <memory>");
        $includes->addText("#include <map>");
        $includes->addText("#include <string>");
        $includes->addText("#include <vector>");

        // Forward declarations inside namespace
        $decls = $fileCode->at("decls");
        $nsCode = $decls->addNamespace(CppHelper::getNamespace($this));

        $nsCode->addCommentLine("Forward declarations");
        $nsCode->addEmptyLine();

        foreach ($this->getTypes() as $type) {
            $typeName = $type->getName();
            $ptrName = CppHelper::getPtrType($typeName);

            if ($type->getKind() == ClassifierKind::EnumType) {
                // An enumeration is an "enum class", it cannot be declared as a class
                $nsCode->addText("enum class {$typeName};");
                $nsCode->addEmptyLine();
                continue;
            }
            if ($type->getKind() == ClassifierKind::BasicType) {
                continue;
            }
            $nsCode->addText("class {$typeName};");
            $nsCode->addTypedef("std::shared_ptr<{$typeName}>", $ptrName);
            $nsCode->addEmptyLine();
        }
    }
}
