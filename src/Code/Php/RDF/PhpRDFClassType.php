<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php\RDF;

use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\PhpFastCode\Php\PhpMethod;

class PhpRDFClassType extends EClassType implements CodeEntityInterface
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
        Log::info("Generating RDF serialization for ClassType '{$typeName}' ...");
        $this->generateWriterCode($typeName);
        $this->generateReaderCode($typeName);
        // Process attributes and references — each adds its own code
        foreach ($this->getAttributes() as $attribute) {
            $attribute->generateCode();
        }
        foreach ($this->getReferences() as $reference) {
            $reference->generateCode();
        }
    }

    /**
     * The call to the same method of the superclass, if it is serializable
     *
     * @param string $prefix and $suffix the name of the method around the name of the class (insert{Class}Fields)
     */
    private function parentCall(string $prefix, string $suffix, string $writerOrReader, string $arguments): ?string
    {
        $parentClass = $this->getParentClass();
        if ($parentClass === null || $parentClass->getName() === Std::ENameClass || !$parentClass->isSerializable()) {
            return null;
        }
        $parentName = PhpHelper::getClassName($parentClass);
        if ($parentClass->getPackage()->getFullName() === $this->getPackage()->getFullName()) {
            return "self::{$prefix}{$parentName}{$suffix}({$arguments})";
        }
        $parentNamespace = PhpHelper::getNamespace($parentClass->getPackage());
        $parentClassName = PhpRDFPackage::className($parentClass->getPackage(), $writerOrReader);
        return "\\{$parentNamespace}\\{$parentClassName}::{$prefix}{$parentName}{$suffix}({$arguments})";
    }

    private function generateWriterCode(string $typeName): void
    {
        $writerMatch = CodeView::getPlace("rdf-writer-match", true);
        $writerMatch?->addMatchArm("{$typeName}::eType", "self::insert{$typeName}Fields(\$obj, \$node, \$ctx)");
        $insertMethods = CodeView::getPlace("rdf-writer-insert-methods", true);
        if ($insertMethods === null) {
            return;
        }
        $insertMethods->addEmptyLine();
        $insertMethods->addCommentBlock("Inserts ONLY the properties declared in {$typeName} (not inherited).", true);
        /** @var PhpMethod $method */
        $method = $insertMethods->addMethod("insert{$typeName}Fields");
        $method->setVisibility("public");
        $method->setStatic(true);
        $method->addParameter("obj", "{$typeName}");
        $method->addParameter("node", "Resource");
        $method->addParameter("ctx", "RDFWriteContext");
        $method->setReturn("void");
        CodeView::link($method, "rdf-writer-insert-{$typeName}");
        $parent = $this->parentCall("insert", "Fields", "Writer", "\$obj, \$node, \$ctx");
        if ($parent !== null) {
            $method->addSentence($parent);
            $method->addEmptyLine();
        }
        $method->addCommentLine("Properties of {$typeName}");
    }

    private function generateReaderCode(string $typeName): void
    {
        $readerMatch = CodeView::getPlace("rdf-reader-match", true);
        $readerMatch?->addMatchArm("{$typeName}::eType", "self::extract{$typeName}Fields(\$obj, \$node, \$ctx)");
        $resolveMatch = CodeView::getPlace("rdf-resolve-match", true);
        $resolveMatch?->addMatchArm("{$typeName}::eType", "self::resolve{$typeName}References(\$obj, \$eResource, \$deserializer)");
        $extractMethods = CodeView::getPlace("rdf-reader-extract-methods", true);
        if ($extractMethods !== null) {
            $extractMethods->addEmptyLine();
            $extractMethods->addCommentBlock("Extracts ONLY the properties declared in {$typeName} (not inherited).", true);
            /** @var PhpMethod $method */
            $method = $extractMethods->addMethod("extract{$typeName}Fields");
            $method->setVisibility("public");
            $method->setStatic(true);
            $method->addParameter("obj", "{$typeName}");
            $method->addParameter("node", "Resource");
            $method->addParameter("ctx", "RDFReadContext");
            $method->setReturn("void");
            CodeView::link($method, "rdf-reader-extract-{$typeName}");
            $parent = $this->parentCall("extract", "Fields", "Reader", "\$obj, \$node, \$ctx");
            if ($parent !== null) {
                $method->addSentence($parent);
                $method->addEmptyLine();
            }
            $method->addCommentLine("Properties of {$typeName}");
        }
        $resolveMethods = CodeView::getPlace("rdf-reader-resolve-methods", true);
        if ($resolveMethods !== null) {
            $resolveMethods->addEmptyLine();
            $resolveMethods->addCommentBlock("Resolves ONLY the non-containment references declared in {$typeName}.", true);
            /** @var PhpMethod $method */
            $method = $resolveMethods->addMethod("resolve{$typeName}References");
            $method->setVisibility("public");
            $method->setStatic(true);
            $method->addParameter("obj", "{$typeName}");
            $method->addParameter("eResource", "EResource");
            $method->addParameter("deserializer", "RDFDeserializer");
            $method->setReturn("void");
            CodeView::link($method, "rdf-reader-resolve-{$typeName}");
            $parent = $this->parentCall("resolve", "References", "Reader", "\$obj, \$eResource, \$deserializer");
            if ($parent !== null) {
                $method->addSentence($parent);
                $method->addEmptyLine();
            }
            $method->addCommentLine("References of {$typeName}");
        }
    }
}
