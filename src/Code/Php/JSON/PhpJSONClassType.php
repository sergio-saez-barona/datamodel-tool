<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php\JSON;

use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpJSONClassType extends EClassType implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if (!$this->isSerializable() || $this->isTransient()) {
            return;
        }

        $typeName = PhpHelper::getClassName($this);
        Log::info("Generating JSON serialization for ClassType '{$typeName}' ...");

        // Writer: add match arm + insertFields method
        $this->generateWriterCode($typeName);

        // Reader: add match arms + extractFields + resolveReferences methods
        $this->generateReaderCode($typeName);

        // Process attributes and references — each adds its own code
        foreach ($this->getAttributes() as $attribute) {
            $attribute->generateCode();
        }

        foreach ($this->getReferences() as $reference) {
            $reference->generateCode();
        }
    }

    private function generateWriterCode(string $typeName): void
    {
        $namespace = PhpHelper::getNamespace($this->getPackage());

        // Add arm to writeObject match
        $writerMatch = CodeView::getPlace("writer-match", true);
        if ($writerMatch !== null) {
            $writerMatch->addMatchArm(
                "{$typeName}::eType",
                "self::insert{$typeName}Fields(\$obj, \$json, \$serializer)"
            );
        }

        // Generate static insertFields method
        $insertMethods = CodeView::getPlace("writer-insert-methods", true);
        if ($insertMethods === null) return;

        $insertMethods->addEmptyLine();
        $insertMethods->addCommentBlock("Inserts ONLY the fields declared in {$typeName} (not inherited).", true);

        /** @var PhpMethod $method */
        $method = $insertMethods->addMethod("insert{$typeName}Fields");
        $method->setVisibility("public");
        $method->setStatic(true);
        $method->addParameter("obj", "{$typeName}");
        $method->addParameter("json", "array&");
        $method->addParameter("serializer", "JSONSerializer");
        CodeView::link($method, "writer-insert-{$typeName}");

        // Delegate to parent's insertFields if parent is serializable (not EClass)
        $parentClass = $this->getParentClass();
        if ($parentClass !== null && $parentClass->getName() !== Std::ENameClass && $parentClass->isSerializable()) {
            $parentName = PhpHelper::getClassName($parentClass);
            $parentNamespace = PhpHelper::getNamespace($parentClass->getPackage());
            $parentPackageName = $parentClass->getPackage()->getName();

            if ($parentClass->getPackage()->getFullName() === $this->getPackage()->getFullName()) {
                // Same package
                $method->addSentence("self::insert{$parentName}Fields(\$obj, \$json, \$serializer)");
            } else {
                // Cross-package delegation
                $method->addSentence("\\{$parentNamespace}\\{$parentPackageName}JSONWriter::insert{$parentName}Fields(\$obj, \$json, \$serializer)");
            }
            $method->addEmptyLine();
        }

        // Place for attribute/reference serialization code (added by PhpJSONAttribute/PhpJSONReference)
        $method->addCommentLine("Fields of {$typeName}");
    }

    private function generateReaderCode(string $typeName): void
    {
        $namespace = PhpHelper::getNamespace($this->getPackage());

        // Add arm to readObject match
        $readerMatch = CodeView::getPlace("reader-match", true);
        if ($readerMatch !== null) {
            $readerMatch->addMatchArm(
                "{$typeName}::eType",
                "self::extract{$typeName}Fields(\$obj, \$data, \$deserializer, \$processedKeys, \$strict)"
            );
        }

        // Add arm to resolveReferences match
        $resolveMatch = CodeView::getPlace("resolve-match", true);
        if ($resolveMatch !== null) {
            $resolveMatch->addMatchArm(
                "{$typeName}::eType",
                "self::resolve{$typeName}References(\$obj, \$eResource, \$deserializer)"
            );
        }

        // Generate static extractFields method
        $extractMethods = CodeView::getPlace("reader-extract-methods", true);
        if ($extractMethods !== null) {
            $extractMethods->addEmptyLine();
            $extractMethods->addCommentBlock("Extracts ONLY the fields declared in {$typeName} (not inherited).", true);

            /** @var PhpMethod $method */
            $method = $extractMethods->addMethod("extract{$typeName}Fields");
            $method->setVisibility("public");
            $method->setStatic(true);
            $method->addParameter("obj", "{$typeName}");
            $method->addParameter("data", "array");
            $method->addParameter("deserializer", "JSONDeserializer");
            $method->addParameter("processedKeys", "array&");
            $method->addParameter("strict", "bool");
            CodeView::link($method, "reader-extract-{$typeName}");

            // Delegate to parent
            $parentClass = $this->getParentClass();
            if ($parentClass !== null && $parentClass->getName() !== Std::ENameClass && $parentClass->isSerializable()) {
                $parentName = PhpHelper::getClassName($parentClass);
                $parentNamespace = PhpHelper::getNamespace($parentClass->getPackage());
                $parentPackageName = $parentClass->getPackage()->getName();

                if ($parentClass->getPackage()->getFullName() === $this->getPackage()->getFullName()) {
                    $method->addSentence("self::extract{$parentName}Fields(\$obj, \$data, \$deserializer, \$processedKeys, \$strict)");
                } else {
                    $method->addSentence("\\{$parentNamespace}\\{$parentPackageName}JSONReader::extract{$parentName}Fields(\$obj, \$data, \$deserializer, \$processedKeys, \$strict)");
                }
                $method->addEmptyLine();
            }

            $method->addCommentLine("Fields of {$typeName}");
        }

        // Generate static resolveReferences method
        $resolveMethods = CodeView::getPlace("reader-resolve-methods", true);
        if ($resolveMethods !== null) {
            $resolveMethods->addEmptyLine();
            $resolveMethods->addCommentBlock("Resolves ONLY the non-containment references declared in {$typeName}.", true);

            /** @var PhpMethod $method */
            $method = $resolveMethods->addMethod("resolve{$typeName}References");
            $method->setVisibility("public");
            $method->setStatic(true);
            $method->addParameter("obj", "{$typeName}");
            $method->addParameter("eResource", "EResource");
            $method->addParameter("deserializer", "JSONDeserializer");
            CodeView::link($method, "reader-resolve-{$typeName}");

            // Delegate to parent
            $parentClass = $this->getParentClass();
            if ($parentClass !== null && $parentClass->getName() !== Std::ENameClass && $parentClass->isSerializable()) {
                $parentName = PhpHelper::getClassName($parentClass);
                $parentNamespace = PhpHelper::getNamespace($parentClass->getPackage());
                $parentPackageName = $parentClass->getPackage()->getName();

                if ($parentClass->getPackage()->getFullName() === $this->getPackage()->getFullName()) {
                    $method->addSentence("self::resolve{$parentName}References(\$obj, \$eResource, \$deserializer)");
                } else {
                    $method->addSentence("\\{$parentNamespace}\\{$parentPackageName}JSONReader::resolve{$parentName}References(\$obj, \$eResource, \$deserializer)");
                }
                $method->addEmptyLine();
            }

            $method->addCommentLine("References of {$typeName}");
        }
    }
}
