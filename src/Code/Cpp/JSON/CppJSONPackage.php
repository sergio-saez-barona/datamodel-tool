<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp\JSON;

use Ssaezba\DataModel\Code\Cpp\CppHelper;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\PhpFastCode\Core\TextBlock;

/**
 * JSON serialization of a package in C++: the classes <Pkg>JSONWriter and <Pkg>JSONReader, which register
 * themselves in JSONSerializer and JSONDeserializer. They have the same structure as the PHP ones
 * (src/Code/Php/JSON) and use the hand-written helpers of ECoreJSON.hpp (namespace ECore::JSON) of the
 * C++ runtime library (datamodel-core-cpp)
 */
class CppJSONPackage extends EPackage implements CodeEntityInterface
{
    /** C++ type of the JSON values (the mapping of EJSONInput and EJSONOutput in core-types.cdml) */
    public const JSONType = "nlohmann::ordered_json";

    /** Namespace of the JSON helpers */
    private const Helpers = "ECore::JSON";

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating C++ JSON serialization for package '{$this->getFullName()}' ...");
        if ($this->isTransient() || empty($this->getSerializableClasses())) {
            Log::info("Package '{$this->getFullName()}' has no serializable types, skipping.");
            return;
        }
        $root = CodeView::at("root");
        $include = $root->getPlace("include", true) ?? $root->addDirectory("include");
        $src = $root->getPlace("src", true) ?? $root->addDirectory("src");
        $this->generateWriter($include, $src);
        $this->generateReader($include, $src);
    }

    /** @return EClassType[] */
    private function getSerializableClasses(): array
    {
        return array_values(array_filter($this->getTypes(),
            fn($type) => $type instanceof EClassType && $type->isSerializable()));
    }

    /** @return ERecordType[] */
    private function getRecords(): array
    {
        return array_values(array_filter($this->getTypes(),
            fn($type) => $type instanceof ERecordType && !$type->isTransient()));
    }

    /**
     * Parent class, if it is serializable and it is not EClass (its fields are inserted by insertEClassFields)
     */
    private static function getSerializableParent(EClassType $class): ?EClassType
    {
        $parent = $class->getParentClass();
        return ($parent !== null && $parent->getName() !== Std::ENameClass && $parent->isSerializable()) ? $parent : null;
    }

    /**
     * #include lines of the headers of the types used by the serializable classes and the records
     */
    private function addTypeIncludes(TextBlock $includes): void
    {
        $headers = [];
        foreach (array_merge($this->getSerializableClasses(), $this->getRecords()) as $type) {
            $headers[$type->getName()] = true;
            $members = $type instanceof EClassType
                ? array_merge($type->getAttributes(), $type->getReferences()) : $type->getAttributes();
            foreach ($members as $member) {
                $classifier = $member->getType()->getClassifier();
                if (!$classifier instanceof EBasicType) {
                    $headers[$classifier->getName()] = true;
                }
            }
        }
        foreach (array_keys($headers) as $header) {
            $includes->addInclude("{$header}.hpp");
        }
    }

    private function addFileHeader(TextBlock $includes, string $base): void
    {
        $includes->addInclude("string", true);
        $includes->addInclude("vector", true);
        $includes->addInclude("nlohmann/json.hpp", true);
        $includes->addEmptyLine();
        $includes->addInclude(CppHelper::getPackageHeaderName($this) . ".hpp");
        $includes->addInclude("ECoreEPackage.hpp");
        $includes->addInclude("{$base}.hpp");
    }

    // ---------------------------------------------------------------------------------------------------------
    // Writer
    // ---------------------------------------------------------------------------------------------------------

    private function generateWriter($include, $src): void
    {
        $json = self::JSONType;
        $writerName = $this->getName() . "JSONWriter";
        $namespace = CppHelper::getNamespace($this);
        // Header
        $fileCode = $include->addHfile($writerName, "hpp");
        $this->addFileHeader($fileCode->at("includes"), "JSONWriter");
        $decls = $fileCode->at("decls");
        $decls->addCommentBlock("JSON writer of the objects of package {$this->getFullName()}", true);
        $nsCode = $decls->addNamespace($namespace);
        $classCode = $nsCode->addClass($writerName, ["ECore::JSONWriter"]);
        $public = $classCode->at("methods.public");
        $public->addMethod($writerName)->setReturn("");
        $public->addCommentBlock("Writes an object of the package", true);
        $method = $public->addMethod("writeObject")->setReturn($json)->setSuffix("override");
        $method->addParameter("obj", "const ECore::EClass_Ptr &");
        $method->addParameter("serializer", "const ECore::JSONSerializer_Ptr &");
        foreach ($this->getSerializableClasses() as $class) {
            $className = CppHelper::getClassName($class);
            $public->addCommentBlock("Inserts the fields declared in {$className} (and its serializable parents)", true);
            $method = $public->addMethod("insert{$className}Fields")->setReturn("static void");
            $method->addParameter("obj", "const " . CppHelper::getPtrType($className) . " &");
            $method->addParameter("json", "{$json} &");
            $method->addParameter("serializer", "const ECore::JSONSerializer_Ptr &");
        }
        foreach ($this->getRecords() as $record) {
            $recordName = CppHelper::getRecordTypeName($record);
            $public->addCommentBlock("Writes a record {$recordName}", true);
            $public->addMethod("write{$recordName}Record")->setReturn("static {$json}")
                ->addParameter("obj", "const {$recordName} &");
        }
        // Source
        $srcFile = $src->addCfile($writerName, "cpp");
        $includes = $srcFile->at("includes");
        $includes->addInclude("stdexcept", true);
        $includes->addEmptyLine();
        $includes->addInclude("{$writerName}.hpp");
        $includes->addInclude("ECoreJSON.hpp");
        $includes->addInclude("JSONSerializer.hpp");
        $this->addTypeIncludes($includes);
        $defs = $srcFile->at("defs");
        $defs->addText("using namespace ECore;");
        $defs->addText("using namespace {$namespace};");
        $defs->addEmptyLine();
        $ctor = $defs->addMethod("{$writerName}::{$writerName}", true)->setReturn("");
        $ctor->addSentence("setPrefix(\"{$this->getFullName()}\")");
        // writeObject
        $defs->addCommentBlock("Writes an object of the package", true);
        $method = $defs->addMethod("{$writerName}::writeObject", true)->setReturn($json);
        $method->addParameter("obj", "const ECore::EClass_Ptr &");
        $method->addParameter("serializer", "const ECore::JSONSerializer_Ptr &");
        $method->addSentence("{$json} json = {$json}::object()");
        $method->addSentence(self::Helpers . "::insertEClassFields(obj, json, serializer)");
        $method->addSentence("const std::string eType = obj->getEType()");
        $this->addDispatch($method, "eType", fn($className) =>
            "insert{$className}Fields(std::dynamic_pointer_cast<{$className}>(obj), json, serializer)");
        $method->addSentence("return json");
        // insert*Fields
        foreach ($this->getSerializableClasses() as $class) {
            $className = CppHelper::getClassName($class);
            $defs->addCommentBlock("Inserts the fields declared in {$className} (and its serializable parents)", true);
            $method = $defs->addMethod("{$writerName}::insert{$className}Fields", true)->setReturn("void");
            $method->addParameter("obj", "const " . CppHelper::getPtrType($className) . " &");
            $method->addParameter("json", "{$json} &");
            $method->addParameter("serializer", "const ECore::JSONSerializer_Ptr &");
            $parent = self::getSerializableParent($class);
            if ($parent) {
                $method->addSentence("insert" . CppHelper::getClassName($parent) . "Fields(obj, json, serializer)");
            }
            $method->addCommentLine("Fields of {$className}");
            foreach ($class->getAttributes() as $attribute) {
                if (!$attribute->isTransient()) {
                    $this->writeAttribute($method, $attribute);
                }
            }
            foreach ($class->getReferences() as $reference) {
                if (self::isSerializedReference($reference)) {
                    $this->writeReference($method, $reference);
                }
            }
            $method->addSentence("(void) serializer");
        }
        // write*Record
        foreach ($this->getRecords() as $record) {
            $recordName = CppHelper::getRecordTypeName($record);
            $defs->addCommentBlock("Writes a record {$recordName}", true);
            $method = $defs->addMethod("{$writerName}::write{$recordName}Record", true)->setReturn($json);
            $method->addParameter("obj", "const {$recordName} &");
            $method->addSentence("{$json} json = {$json}::object()");
            foreach ($record->getAttributes() as $attribute) {
                if (!$attribute->isTransient()) {
                    $this->writeAttribute($method, $attribute, ".");
                }
            }
            $method->addSentence("return json");
        }
        // Registration
        $defs->addEmptyLine();
        $defs->addCommentLine("Registers the writer when the program starts");
        $defs->addText("static const bool registered = [] {");
        $defs->addTab();
        $defs->addSentence("JSONSerializer::getInstance()->addToWriters(std::make_shared<{$writerName}>(), \"\")");
        $defs->addSentence("return true");
        $defs->addUntab();
        $defs->addText("}();");
    }

    /**
     * if / else if chain on the eType of the serializable classes
     */
    private function addDispatch(TextBlock $method, string $eType, callable $call): void
    {
        $first = true;
        foreach ($this->getSerializableClasses() as $class) {
            $className = CppHelper::getClassName($class);
            $method->addText(($first ? "if" : "} else if") . " ({$eType} == {$className}::eType) {");
            $method->addTab();
            $method->addSentence($call($className));
            $method->addUntab();
            $first = false;
        }
        $method->addText("} else {");
        $method->addTab();
        $method->addSentence("throw std::runtime_error(\"Unknown eType: \" + {$eType})");
        $method->addUntab();
        $method->addText("}");
    }

    /**
     * Expression that converts a value of the attribute type to the value written in JSON, and the name of
     * the put/add helper
     *
     * @return array{0: string, 1: string} [helper suffix, expression]
     */
    private static function writeValue(EClassifier $classifier, string $value): array
    {
        if ($classifier instanceof EEnumType) {
            return ["EString", CppHelper::getEnumName($classifier) . "Enum::toString({$value})"];
        }
        if ($classifier instanceof ERecordType) {
            return ["JSONObject", "write" . CppHelper::getRecordTypeName($classifier) . "Record({$value})"];
        }
        return [$classifier->getName(), $value];
    }

    private function writeAttribute(TextBlock $method, EAttribute $attribute, string $access = "->"): void
    {
        $name = $attribute->getName();
        $getter = "obj{$access}" . CppHelper::getMethodName("get", $attribute) . "()";
        $classifier = $attribute->getType()->getClassifier();
        $helpers = self::Helpers;
        $json = self::JSONType;
        switch ($attribute->getCardinality()->getKind()) {
            case CardinalityKind::Single:
                [$suffix, $value] = self::writeValue($classifier, $getter);
                $method->addSentence("{$helpers}::put{$suffix}(json, \"{$name}\", {$value})");
                break;
            case CardinalityKind::Array:
                [$suffix, $value] = self::writeValue($classifier, "value");
                $method->addSentence("{$json} {$name}Array = {$json}::array()");
                $method->addText("for (const auto & value : {$getter}) {");
                $method->addTab();
                $method->addSentence("{$helpers}::add{$suffix}({$name}Array, {$value})");
                $method->addUntab();
                $method->addText("}");
                $method->addSentence("{$helpers}::putJSONArray(json, \"{$name}\", {$name}Array)");
                break;
            case CardinalityKind::Map:
                [$suffix, $value] = self::writeValue($classifier, "entry.second");
                $method->addSentence("{$json} {$name}Map = {$json}::object()");
                $method->addText("for (const auto & entry : {$getter}) {");
                $method->addTab();
                $method->addSentence("{$helpers}::put{$suffix}({$name}Map, entry.first, {$value})");
                $method->addUntab();
                $method->addText("}");
                $method->addSentence("{$helpers}::putJSONObject(json, \"{$name}\", {$name}Map)");
                break;
        }
    }

    /**
     * Inverse references (normal with a target) and refinements are not serialized, as in PHP
     */
    private static function isSerializedReference(EReference $reference): bool
    {
        if ($reference->isTransient() || $reference->isRefinement()) {
            return false;
        }
        return !(!empty($reference->getTarget()) && $reference->getRelationKind() === ReferenceRelationship::Normal);
    }

    private function writeReference(TextBlock $method, EReference $reference): void
    {
        $name = $reference->getName();
        $getter = "obj->" . CppHelper::getMethodName("get", $reference) . "()";
        $containment = $reference->getRelationKind() === ReferenceRelationship::Containment;
        $helpers = self::Helpers;
        $json = self::JSONType;
        switch ($reference->getCardinality()->getKind()) {
            case CardinalityKind::Single:
                $method->addSentence($containment
                    ? "{$helpers}::putEObject(json, \"{$name}\", {$getter}, serializer)"
                    : "{$helpers}::putEReference(json, \"{$name}\", {$getter})");
                break;
            case CardinalityKind::Array:
                $method->addSentence("{$json} {$name}Array = {$json}::array()");
                $method->addText("for (const auto & ref : {$getter}) {");
                $method->addTab();
                $method->addSentence($containment
                    ? "{$helpers}::addEObject({$name}Array, ref, serializer)"
                    : "{$helpers}::addEReference({$name}Array, ref)");
                $method->addUntab();
                $method->addText("}");
                $method->addSentence("{$helpers}::putJSONArray(json, \"{$name}\", {$name}Array)");
                break;
            case CardinalityKind::Map:
                $method->addSentence("{$json} {$name}Map = {$json}::object()");
                $method->addText("for (const auto & entry : {$getter}) {");
                $method->addTab();
                $method->addSentence($containment
                    ? "{$helpers}::putEObject({$name}Map, entry.first, entry.second, serializer)"
                    : "{$helpers}::putEReference({$name}Map, entry.first, entry.second)");
                $method->addUntab();
                $method->addText("}");
                $method->addSentence("{$helpers}::putJSONObject(json, \"{$name}\", {$name}Map)");
                break;
        }
    }

    // ---------------------------------------------------------------------------------------------------------
    // Reader
    // ---------------------------------------------------------------------------------------------------------

    private function generateReader($include, $src): void
    {
        $json = self::JSONType;
        $readerName = $this->getName() . "JSONReader";
        $namespace = CppHelper::getNamespace($this);
        $extractParameters = function ($method, string $className) use ($json) {
            $method->addParameter("obj", "const " . CppHelper::getPtrType($className) . " &");
            $method->addParameter("data", "const {$json} &");
            $method->addParameter("deserializer", "const ECore::JSONDeserializer_Ptr &");
            $method->addParameter("processedKeys", "std::vector<std::string> &");
            $method->addParameter("strict", "bool");
        };
        $resolveParameters = function ($method, string $className) {
            $method->addParameter("obj", "const " . CppHelper::getPtrType($className) . " &");
            $method->addParameter("eResource", "const ECore::EResource_Ptr &");
            $method->addParameter("deserializer", "const ECore::JSONDeserializer_Ptr &");
        };
        // Header
        $fileCode = $include->addHfile($readerName, "hpp");
        $this->addFileHeader($fileCode->at("includes"), "JSONReader");
        $decls = $fileCode->at("decls");
        $decls->addCommentBlock("JSON reader of the objects of package {$this->getFullName()}", true);
        $nsCode = $decls->addNamespace($namespace);
        $classCode = $nsCode->addClass($readerName, ["ECore::JSONReader"]);
        $public = $classCode->at("methods.public");
        $public->addMethod($readerName)->setReturn("");
        $public->addCommentBlock("Reads an object of the package (its references are resolved later)", true);
        $method = $public->addMethod("readObject")->setReturn("ECore::EClass_Ptr")->setSuffix("override");
        $method->addParameter("data", "const {$json} &");
        $method->addParameter("deserializer", "const ECore::JSONDeserializer_Ptr &");
        $method->addParameter("strict", "bool");
        $public->addCommentBlock("Resolves the references of an object that has been read", true);
        $method = $public->addMethod("resolveReferences")->setReturn("void")->setSuffix("override");
        $resolveParameters($method, "ECore::EClass");
        foreach ($this->getSerializableClasses() as $class) {
            $className = CppHelper::getClassName($class);
            $public->addCommentBlock("Extracts the fields declared in {$className} (and its serializable parents)", true);
            $extractParameters($public->addMethod("extract{$className}Fields")->setReturn("static void"), $className);
            $public->addCommentBlock("Resolves the references declared in {$className} (and its serializable parents)", true);
            $resolveParameters($public->addMethod("resolve{$className}References")->setReturn("static void"), $className);
        }
        foreach ($this->getRecords() as $record) {
            $recordName = CppHelper::getRecordTypeName($record);
            $public->addCommentBlock("Reads a record {$recordName}", true);
            $public->addMethod("read{$recordName}Record")->setReturn("static {$recordName}")
                ->addParameter("data", "const {$json} &");
        }
        // Source
        $srcFile = $src->addCfile($readerName, "cpp");
        $includes = $srcFile->at("includes");
        $includes->addInclude("algorithm", true);
        $includes->addInclude("stdexcept", true);
        $includes->addEmptyLine();
        $includes->addInclude("{$readerName}.hpp");
        $includes->addInclude("ECoreJSON.hpp");
        $includes->addInclude("EResource.hpp");
        $includes->addInclude("JSONDeserializer.hpp");
        $includes->addInclude("SingleReference.hpp");
        $includes->addInclude("ArrayReferences.hpp");
        $includes->addInclude("MapReferences.hpp");
        $this->addTypeIncludes($includes);
        $defs = $srcFile->at("defs");
        $defs->addText("using namespace ECore;");
        $defs->addText("using namespace {$namespace};");
        $defs->addEmptyLine();
        $ctor = $defs->addMethod("{$readerName}::{$readerName}", true)->setReturn("");
        $ctor->addSentence("setPrefix(\"{$this->getFullName()}\")");
        // readObject
        $defs->addCommentBlock("Reads an object of the package (its references are resolved later)", true);
        $method = $defs->addMethod("{$readerName}::readObject", true)->setReturn("ECore::EClass_Ptr");
        $method->addParameter("data", "const {$json} &");
        $method->addParameter("deserializer", "const ECore::JSONDeserializer_Ptr &");
        $method->addParameter("strict", "bool");
        $method->addSentence("std::vector<std::string> processedKeys");
        $method->addSentence("ECore::EClass_Ptr obj = " . self::Helpers . "::createEObject(data, processedKeys)");
        $method->addSentence("const std::string eType = obj->getEType()");
        $this->addDispatch($method, "eType", fn($className) =>
            "extract{$className}Fields(std::dynamic_pointer_cast<{$className}>(obj), data, deserializer, processedKeys, strict)");
        $method->addText("if (strict) {");
        $method->addTab();
        $method->addSentence(self::Helpers . "::checkUnknownFields(data, processedKeys)");
        $method->addUntab();
        $method->addText("}");
        $method->addSentence("return obj");
        // resolveReferences
        $defs->addCommentBlock("Resolves the references of an object that has been read", true);
        $method = $defs->addMethod("{$readerName}::resolveReferences", true)->setReturn("void");
        $resolveParameters($method, "ECore::EClass");
        $method->addSentence("const std::string eType = obj->getEType()");
        $this->addDispatch($method, "eType", fn($className) =>
            "resolve{$className}References(std::dynamic_pointer_cast<{$className}>(obj), eResource, deserializer)");
        foreach ($this->getSerializableClasses() as $class) {
            $className = CppHelper::getClassName($class);
            $parent = self::getSerializableParent($class);
            // extract
            $defs->addCommentBlock("Extracts the fields declared in {$className} (and its serializable parents)", true);
            $extract = $defs->addMethod("{$readerName}::extract{$className}Fields", true)->setReturn("void");
            $extractParameters($extract, $className);
            if ($parent) {
                $extract->addSentence("extract" . CppHelper::getClassName($parent) .
                    "Fields(obj, data, deserializer, processedKeys, strict)");
            }
            $extract->addCommentLine("Fields of {$className}");
            // resolve
            $defs->addCommentBlock("Resolves the references declared in {$className} (and its serializable parents)", true);
            $resolve = $defs->addMethod("{$readerName}::resolve{$className}References", true)->setReturn("void");
            $resolveParameters($resolve, $className);
            if ($parent) {
                $resolve->addSentence("resolve" . CppHelper::getClassName($parent) . "References(obj, eResource, deserializer)");
            }
            $resolve->addCommentLine("References of {$className}");
            foreach ($class->getAttributes() as $attribute) {
                if (!$attribute->isTransient()) {
                    $this->readAttribute($extract, $attribute);
                }
            }
            foreach ($class->getReferences() as $reference) {
                if (self::isSerializedReference($reference)) {
                    $this->readReference($extract, $resolve, $reference);
                }
            }
            $extract->addSentence("(void) deserializer");
            $extract->addSentence("(void) strict");
            $resolve->addSentence("(void) obj");
            $resolve->addSentence("(void) eResource");
            $resolve->addSentence("(void) deserializer");
        }
        // read*Record
        foreach ($this->getRecords() as $record) {
            $recordName = CppHelper::getRecordTypeName($record);
            $defs->addCommentBlock("Reads a record {$recordName}", true);
            $method = $defs->addMethod("{$readerName}::read{$recordName}Record", true)->setReturn($recordName);
            $method->addParameter("data", "const {$json} &");
            $method->addSentence("{$recordName} obj = {$recordName}::create()");
            foreach ($record->getAttributes() as $attribute) {
                if (!$attribute->isTransient()) {
                    $this->readAttribute($method, $attribute, ".", false);
                }
            }
            $method->addSentence("return obj");
        }
        // Registration
        $defs->addEmptyLine();
        $defs->addCommentLine("Registers the reader when the program starts");
        $defs->addText("static const bool registered = [] {");
        $defs->addTab();
        $defs->addSentence("JSONDeserializer::getInstance()->addToReaders(std::make_shared<{$readerName}>(), \"\")");
        $defs->addSentence("return true");
        $defs->addUntab();
        $defs->addText("}();");
    }

    /**
     * Expression that converts a JSON value to a value of the attribute type
     */
    private static function readValue(EClassifier $classifier, string $value): string
    {
        if ($classifier instanceof EEnumType) {
            return CppHelper::getEnumName($classifier) . "Enum::toEnum({$value}.get<std::string>())";
        }
        if ($classifier instanceof ERecordType) {
            return "read" . CppHelper::getRecordTypeName($classifier) . "Record({$value})";
        }
        $native = $classifier->findInRepresentations("c++");
        return "{$value}.get<" . ($native ? $native->getNativeType() : "std::string") . ">()";
    }

    private function readAttribute(TextBlock $method, EAttribute $attribute, string $access = "->", bool $inClass = true): void
    {
        $name = $attribute->getName();
        $classifier = $attribute->getType()->getClassifier();
        $target = "obj{$access}";
        $setter = CppHelper::getMethodName("set", $attribute);
        $adder = CppHelper::getMethodName("add", $attribute);
        $strict = $inClass ? "strict" : "false";
        switch ($attribute->getCardinality()->getKind()) {
            case CardinalityKind::Single:
                if ($classifier instanceof EBasicType) {
                    $method->addSentence("{$target}{$setter}(" . self::Helpers . "::get{$classifier->getName()}(data, \"{$name}\", {$strict}))");
                } else {
                    $method->addText("if (data.contains(\"{$name}\")) {");
                    $method->addTab();
                    $method->addSentence("{$target}{$setter}(" . self::readValue($classifier, "data.at(\"{$name}\")") . ")");
                    $method->addUntab();
                    $method->addText("}");
                }
                break;
            case CardinalityKind::Array:
                $method->addText("if (data.contains(\"{$name}\")) {");
                $method->addTab();
                $method->addText("for (const auto & value : data.at(\"{$name}\")) {");
                $method->addTab();
                $method->addSentence("{$target}{$adder}(" . self::readValue($classifier, "value") . ")");
                $method->addUntab();
                $method->addText("}");
                $method->addUntab();
                $method->addText("}");
                break;
            case CardinalityKind::Map:
                $method->addText("if (data.contains(\"{$name}\")) {");
                $method->addTab();
                $method->addText("for (const auto & entry : data.at(\"{$name}\").items()) {");
                $method->addTab();
                $method->addSentence("{$target}{$adder}(" . self::readValue($classifier, "entry.value()") . ", entry.key())");
                $method->addUntab();
                $method->addText("}");
                $method->addUntab();
                $method->addText("}");
                break;
        }
        if ($inClass) {
            $method->addSentence("processedKeys.push_back(\"{$name}\")");
        }
    }

    private function readReference(TextBlock $extract, TextBlock $resolve, EReference $reference): void
    {
        $name = $reference->getName();
        $typeName = CppHelper::getClassName($reference->getTypeClass());
        $setter = CppHelper::getMethodName("set", $reference);
        $adder = CppHelper::getMethodName("add", $reference);
        $containment = $reference->getRelationKind() === ReferenceRelationship::Containment;
        $key = "obj->getEId() + \"#{$name}\"";
        $cast = fn($value) => "std::dynamic_pointer_cast<{$typeName}>({$value})";
        switch ($reference->getCardinality()->getKind()) {
            case CardinalityKind::Single:
                $extract->addText("if (data.contains(\"{$name}\") && !data.at(\"{$name}\").is_null()) {");
                $extract->addTab();
                $extract->addSentence($containment
                    ? "obj->{$setter}(" . $cast("deserializer->readObject(data.at(\"{$name}\"), strict)") . ")"
                    : "deserializer->addSingleReference({$key}, data.at(\"{$name}\").get<std::string>())");
                $extract->addUntab();
                $extract->addText("}");
                if (!$containment) {
                    $required = $reference->getCardinality()->isRequired() ? "true" : "false";
                    $resolve->addText("if (auto reference = deserializer->getSingleReference({$key}, {$required})) {");
                    $resolve->addTab();
                    $resolve->addSentence("obj->{$setter}(" .
                        $cast("deserializer->resolveReference(reference->getReferenceValue(), true)") . ")");
                    $resolve->addUntab();
                    $resolve->addText("}");
                }
                break;
            case CardinalityKind::Array:
                $extract->addText("if (data.contains(\"{$name}\")) {");
                $extract->addTab();
                $extract->addText("for (const auto & value : data.at(\"{$name}\")) {");
                $extract->addTab();
                $extract->addSentence($containment
                    ? "obj->{$adder}(" . $cast("deserializer->readObject(value, strict)") . ")"
                    : "deserializer->addArrayReference({$key}, value.get<std::string>())");
                $extract->addUntab();
                $extract->addText("}");
                $extract->addUntab();
                $extract->addText("}");
                if (!$containment) {
                    // An empty collection has no pending references
                    $resolve->addText("if (auto references = deserializer->getArrayReferences({$key}, false)) {");
                    $resolve->addTab();
                    $resolve->addText("for (const auto & targetEId : references->getArrayReferenceValues()) {");
                    $resolve->addTab();
                    $resolve->addSentence("obj->{$adder}(" . $cast("deserializer->resolveReference(targetEId, true)") . ")");
                    $resolve->addUntab();
                    $resolve->addText("}");
                    $resolve->addUntab();
                    $resolve->addText("}");
                }
                break;
            case CardinalityKind::Map:
                $extract->addText("if (data.contains(\"{$name}\")) {");
                $extract->addTab();
                $extract->addText("for (const auto & entry : data.at(\"{$name}\").items()) {");
                $extract->addTab();
                $extract->addSentence($containment
                    ? "obj->{$adder}(" . $cast("deserializer->readObject(entry.value(), strict)") . ", entry.key())"
                    : "deserializer->addMapReference({$key}, entry.key(), entry.value().get<std::string>())");
                $extract->addUntab();
                $extract->addText("}");
                $extract->addUntab();
                $extract->addText("}");
                if (!$containment) {
                    $resolve->addText("if (auto references = deserializer->getMapReferences({$key}, false)) {");
                    $resolve->addTab();
                    $resolve->addText("for (const auto & entry : references->getMapReferenceValues()) {");
                    $resolve->addTab();
                    $resolve->addSentence("obj->{$adder}(" . $cast("deserializer->resolveReference(entry.second, true)") .
                        ", entry.first)");
                    $resolve->addUntab();
                    $resolve->addText("}");
                    $resolve->addUntab();
                    $resolve->addText("}");
                }
                break;
        }
        $extract->addSentence("processedKeys.push_back(\"{$name}\")");
    }
}
