<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php\JSON;

use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpMatch;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpJSONPackage extends EPackage implements CodeEntityInterface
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
            if ($type instanceof EInterfaceType) {
                continue;
            }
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
     * Extends \Ssaezba\DataModelCore\JSONWriter for polymorphic dispatch from JSONSerializer.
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

        $fileCode->addUse(PhpHelper::CoreNamespace . "\\EClass");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\JSONWriter");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\JSONSerializer");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\ECoreJSONWriter");
        $fileCode->addEmptyLine();

        // Writer class extending JSONWriter
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($writerName);
        $classCode->setSuperclass("JSONWriter");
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
        $writeObject->addParameter("serializer", "JSONSerializer");
        $writeObject->setReturn("array");

        $writeObject->addSentence("\$json = []");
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
     * Extends \Ssaezba\DataModelCore\JSONReader for polymorphic dispatch from JSONDeserializer.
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

        $fileCode->addUse(PhpHelper::CoreNamespace . "\\EClass");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\EResource");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\JSONReader");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\JSONDeserializer");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\ECoreJSONReader");
        $fileCode->addEmptyLine();

        // Reader class extending JSONReader
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($readerName);
        $classCode->setSuperclass("JSONReader");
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
        $readObject->addParameter("deserializer", "JSONDeserializer");
        $readObject->addParameter("strict", "bool", "false");
        $readObject->setReturn("EClass");

        $readObject->addSentence("\$processedKeys = []");
        $readObject->addSentence("\$obj = ECoreJSONReader::createEObject(\$data, \$processedKeys)");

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
        $resolveRefs->addParameter("deserializer", "JSONDeserializer");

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
