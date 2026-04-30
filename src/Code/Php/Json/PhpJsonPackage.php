<?php

namespace ItiCps\Idmt\Code\Php\Json;

use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMatch;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Idmt\Code\Php\PhpHelper;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Support\Facades\Log;

class PhpJsonPackage extends EPackage implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating JSON serialization for package '{$this->getFullName()}' ...");

        if ($this->isTransient()) {
            Log::info("Package '{$this->getFullName()}' is transient, skipping JSON serialization.");
            return;
        }

        if (!$this->hasSerializableTypes()) {
            Log::info("Package '{$this->getFullName()}' has no serializable types, skipping.");
            return;
        }

        $this->generateWriter();
        $this->generateReader();

        // Process Types — each type adds its own code to Writer/Reader
        foreach ($this->getTypes() as $type) {
            $type->generateCode();
        }
    }

    private function hasSerializableTypes(): bool
    {
        foreach ($this->getTypes() as $type) {
            if ($type instanceof EClassType && $type->isSerializable()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Generates the {PackageName}JSONWriter class file.
     * Extends \ECore\JsonWriter for polymorphic dispatch from JSONSerializer.
     */
    private function generateWriter(): void
    {
        $packageName = $this->getName();
        $namespace = PhpHelper::getNamespace($this);
        $writerName = "{$packageName}JSONWriter";
        $prefix = $this->getFullName();

        Log::info("Generating writer '{$writerName}' ...");

        // Create file
        $fileCode = CodeView::at("root")->addFile($writerName, $namespace);
        CodeView::link($fileCode, "writer-file");

        $fileCode->addUse("\\ECore\\EClass");
        $fileCode->addUse("\\ECore\\JsonWriter");
        $fileCode->addUse("\\ECore\\JsonSerializer");
        $fileCode->addUse("\\ECore\\ECoreJSONWriter");
        $fileCode->addEmptyLine();

        // Writer class extending JsonWriter
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($writerName);
        $classCode->setSuperclass("JsonWriter");
        CodeView::link($classCode, "writer-class");

        // Constructor
        $constructor = $classCode->at("methods.public")->addMethod("__construct");
        $constructor->setVisibility("public");
        $constructor->addSentence("parent::__construct()");
        $constructor->addSentence("\$this->setPrefix('{$prefix}')");

        // writeObject() — instance method, dispatches to static insert*Fields
        $writeObject = $classCode->at("methods.public")->addMethod("writeObject");
        $writeObject->setVisibility("public");
        $writeObject->addParameter("obj", "EClass");
        $writeObject->setReturn("array");

        $writeObject->addSentence("\$json = []");
        $writeObject->addSentence("\$serializer = \$this->getSerializer()");
        $writeObject->addSentence("ECoreJSONWriter::insertEClassFields(\$obj, \$json, \$serializer)");

        /** @var PhpMatch $matchCode */
        $matchCode = $writeObject->addMatch('$obj->getEType()');
        $matchCode->setDefault("throw new \\RuntimeException(\"Unknown eType: \" . \$obj->getEType())");
        CodeView::link($matchCode, "writer-match");

        $writeObject->addSentence("return \$json");

        // Place for static insert*Fields methods (added by ClassTypes)
        $insertMethods = $classCode->at("methods.public")->addTextBlock();
        CodeView::link($insertMethods, "writer-insert-methods");

        // Place for static write*Record methods (added by RecordTypes)
        $dtMethods = $classCode->at("methods.public")->addTextBlock();
        CodeView::link($dtMethods, "writer-dt-methods");
        $classCode->at("methods.public")->addTextBlock()->as("writer-dt-methods");

        // Auto-register writer in JSONSerializer (after the class)
        $fileCode->addEmptyLine();
        $fileCode->addCommentLine("Auto-register writer");
        $fileCode->addString("JSONSerializer::getInstance()->addToWriters(new {$writerName}());");
    }

    /**
     * Generates the {PackageName}JSONReader class file.
     * Extends \ECore\JsonReader for polymorphic dispatch from JSONDeserializer.
     */
    private function generateReader(): void
    {
        $packageName = $this->getName();
        $namespace = PhpHelper::getNamespace($this);
        $readerName = "{$packageName}JSONReader";
        $prefix = $this->getFullName();

        Log::info("Generating reader '{$readerName}' ...");

        // Create file
        $fileCode = CodeView::at("root")->addFile($readerName, $namespace);
        CodeView::link($fileCode, "reader-file");

        $fileCode->addUse("\\ECore\\EClass");
        $fileCode->addUse("\\ECore\\EResource");
        $fileCode->addUse("\\ECore\\JsonReader");
        $fileCode->addUse("\\ECore\\JsonDeserializer");
        $fileCode->addUse("\\ECore\\ECoreJSONReader");
        $fileCode->addEmptyLine();

        // Reader class extending JsonReader
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($readerName);
        $classCode->setSuperclass("JsonReader");
        CodeView::link($classCode, "reader-class");

        // Constructor
        $constructor = $classCode->at("methods.public")->addMethod("__construct");
        $constructor->setVisibility("public");
        $constructor->addSentence("parent::__construct()");
        $constructor->addSentence("\$this->setPrefix('{$prefix}')");

        // readObject() — instance method, dispatches to static extract*Fields
        $readObject = $classCode->at("methods.public")->addMethod("readObject");
        $readObject->setVisibility("public");
        $readObject->addParameter("data", "array");
        $readObject->addParameter("strict", "bool", "false");
        $readObject->setReturn("EClass");

        $readObject->addSentence("\$processedKeys = []");
        $readObject->addSentence("\$deserializer = \$this->getJsonDeserializer()");
        $readObject->addSentence("\$obj = ECoreJSONReader::createEObject(\$data, \$deserializer, \$processedKeys)");

        /** @var PhpMatch $readMatchCode */
        $readMatchCode = $readObject->addMatch('$obj->getEType()');
        $readMatchCode->setDefault("throw new \\RuntimeException(\"Unknown eType: {\$obj->getEType()}\")");
        CodeView::link($readMatchCode, "reader-match");

        // Strict mode: check for unknown fields
        $ifStrict = $readObject->addIf('$strict');
        $ifStrict->addSentence("\$unknownKeys = array_diff(array_keys(\$data), \$processedKeys)");
        $ifUnknown = $ifStrict->addIf('!empty($unknownKeys)');
        $ifUnknown->addSentence("throw new \\RuntimeException(\"Unknown fields: \" . implode(', ', \$unknownKeys))");

        $readObject->addSentence("return \$obj");

        // resolveReferences() — instance method, dispatches to static resolve*References
        $resolveRefs = $classCode->at("methods.public")->addMethod("resolveReferences");
        $resolveRefs->setVisibility("public");
        $resolveRefs->addParameter("obj", "EClass");
        $resolveRefs->addParameter("eResource", "EResource");

        $resolveRefs->addSentence("\$deserializer = \$this->getDeserializer()");

        /** @var PhpMatch $resolveMatchCode */
        $resolveMatchCode = $resolveRefs->addMatch('$obj->getEType()');
        $resolveMatchCode->setDefault("throw new \\RuntimeException(\"Unknown eType: \" . \$obj->getEType())");
        CodeView::link($resolveMatchCode, "resolve-match");

        // Place for static extract*Fields methods (added by ClassTypes)
        $extractMethods = $classCode->at("methods.public")->addTextBlock();
        CodeView::link($extractMethods, "reader-extract-methods");

        // Place for static resolve*References methods (added by ClassTypes)
        $resolveMethods = $classCode->at("methods.public")->addTextBlock();
        CodeView::link($resolveMethods, "reader-resolve-methods");

        // Place for static read*Record methods (added by RecordTypes)
        $readerDtMethods = $classCode->at("methods.public")->addTextBlock();
        CodeView::link($readerDtMethods, "reader-dt-methods");

        // Auto-register reader in JSONDeserializer (after the class)
        $fileCode->addEmptyLine();
        $fileCode->addCommentLine("Auto-register reader");
        $fileCode->addString("JSONDeserializer::getInstance()->addToReaders(new {$readerName}());");
    }
}
