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
use Ssaezba\DataModel\Code\RdfNames;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\ReferenceResolution;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpMatch;

/**
 * The RDF writer and reader of a package: `<Package>RDFWriter` and `<Package>RDFReader`, that extend the classes of
 * ssaezba/datamodel-rdf. The types of the package add their methods to them.
 */
class PhpRDFPackage extends EPackage implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating RDF serialization for package '{$this->getFullName()}' ...");
        if ($this->isTransient()) {
            Log::info("Package '{$this->getFullName()}' is transient, skipping RDF serialization.");
            return;
        }
        if (!$this->hasSerializableTypes()) {
            Log::info("Package '{$this->getFullName()}' has no serializable types, skipping.");
            return;
        }
        $this->checkModel();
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
     * The classes of the package that are written (serializable and not transient)
     *
     * @return EClassType[]
     */
    private function writtenClasses(): array
    {
        return array_values(array_filter($this->getTypes(),
            fn($type) => $type instanceof EClassType && $type->isSerializable() && !$type->isTransient()));
    }

    /**
     * Checks that the model can be written as RDF. They are errors of the generation, not of the model, since they
     * depend on the format
     */
    private function checkModel(): void
    {
        $vocabularyMissing = false;
        foreach ($this->getTypes() as $type) {
            if ($type instanceof EClassType ? ($type->isSerializable() && !$type->isTransient())
                    : ($type instanceof ERecordType && !$type->isTransient())) {
                $vocabularyMissing = $vocabularyMissing || RdfNames::typeURI($type) === null;
                foreach ($type->getAttributes() as $attribute) {
                    if (!PhpRDFAttribute::isWritten($attribute)) {
                        continue;
                    }
                    $vocabularyMissing = $vocabularyMissing || RdfNames::propertyURI($attribute) === null;
                    if ($attribute->getCardinality()->getKind() === CardinalityKind::Map) {
                        Log::critical("Attribute '{$attribute->getName()}' of '{$type->getName()}': a map of values cannot be "
                            . "written in RDF (the keys are lost). Use an array");
                    }
                }
                if (!$type instanceof EClassType) {
                    continue;
                }
                foreach ($type->getReferences() as $reference) {
                    if (!PhpRDFReference::isWritten($reference)) {
                        continue;
                    }
                    $vocabularyMissing = $vocabularyMissing || RdfNames::propertyURI($reference) === null;
                    if ($reference->getCardinality()->getKind() === CardinalityKind::Map
                            && $reference->getResolutionKind() !== ReferenceResolution::Immediate) {
                        Log::critical("Reference '{$reference->getName()}' of '{$type->getName()}': a map with resolution kind '"
                            . ReferenceResolution::toString($reference->getResolutionKind()) . "' cannot be written in RDF. Use an array");
                    }
                }
            }
        }
        if ($vocabularyMissing) {
            Log::critical("Package '{$this->getFullName()}' needs 'with rdf::vocabulary = <alias>' to generate RDF");
        }
    }

    /**
     * Name of the writer or reader class of a package
     */
    public static function className(EPackage $package, string $kind): string
    {
        return $package->getName() . "RDF" . $kind;
    }

    /**
     * Expression of the constant eType of a class, valid in the writer and reader of this package
     */
    private function eTypeOf(EClassType $class): string
    {
        $name = PhpHelper::getClassName($class);
        if ($class->getPackage()->getFullName() === $this->getFullName()) {
            return "{$name}::eType";
        }
        return "\\" . PhpHelper::getNamespace($class->getPackage()) . "\\{$name}::eType";
    }

    /**
     * The nearest class, the class itself included, that satisfies a test
     */
    private static function nearest(EClassType $class, callable $test): ?EClassType
    {
        for ($current = $class; $current !== null && $current->getName() !== Std::ENameClass; $current = $current->getParentClass()) {
            if ($test($current)) {
                return $current;
            }
        }
        return null;
    }

    private static function quote(string $text): string
    {
        return "'" . addcslashes($text, "'\\") . "'";
    }

    /**
     * Generates the {PackageName}RDFWriter class file.
     */
    private function generateWriter(): void
    {
        $writerName = self::className($this, "Writer");
        $namespace = PhpHelper::getNamespace($this);
        $prefix = $this->getFullName();
        Log::info("Generating writer '{$writerName}' ...");
        $fileCode = CodeView::at("root")->addFile($writerName, $namespace);
        CodeView::link($fileCode, "rdf-writer-file");
        $fileCode->addUse("EasyRdf\\Resource");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\EClass");
        $fileCode->addUse(PhpHelper::RdfNamespace . "\\RDFWriter");
        $fileCode->addUse(PhpHelper::RdfNamespace . "\\RDFSerializer");
        $fileCode->addUse(PhpHelper::RdfNamespace . "\\RDFWriteContext");
        $fileCode->addUse(PhpHelper::RdfNamespace . "\\ECoreRDFWriter");
        $fileCode->addEmptyLine();
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($writerName);
        $classCode->setSuperclass("RDFWriter");
        CodeView::link($classCode, "rdf-writer-class");
        $constructor = $classCode->at("methods.public")->addMethod("__construct");
        $constructor->setVisibility("public");
        $constructor->addSentence("parent::__construct()");
        $constructor->addSentence("\$this->setPrefix('{$prefix}')");
        // writeObject(): dispatches to the static insert*Fields methods
        $writeObject = $classCode->at("methods.public")->addMethod("writeObject");
        $writeObject->setVisibility("public");
        $writeObject->addParameter("obj", "EClass");
        $writeObject->addParameter("node", "Resource");
        $writeObject->addParameter("ctx", "RDFWriteContext");
        $writeObject->setReturn("void");
        /** @var PhpMatch $matchCode */
        $matchCode = $writeObject->addMatch('$obj->getEType()');
        $matchCode->setDefault("throw new \\RuntimeException(\"Unknown eType: \" . \$obj->getEType())");
        CodeView::link($matchCode, "rdf-writer-match");
        // getTypeURI()
        $getTypeURI = $classCode->at("methods.public")->addMethod("getTypeURI");
        $getTypeURI->setVisibility("public");
        $getTypeURI->addParameter("eType", "string");
        $getTypeURI->setReturn("string");
        $typeMatch = $getTypeURI->addMatch('$eType', null, true);
        $typeMatch->setDefault("throw new \\RuntimeException(\"Unknown eType: \" . \$eType)");
        // getKey() and getPath()
        $getKey = $classCode->at("methods.public")->addMethod("getKey");
        $getKey->setVisibility("public");
        $getKey->addParameter("obj", "EClass");
        $getKey->setReturn("string");
        $keyMatch = $getKey->addMatch('$obj->getEType()', null, true);
        $keyMatch->setDefault("''");
        $getPath = $classCode->at("methods.public")->addMethod("getPath");
        $getPath->setVisibility("public");
        $getPath->addParameter("obj", "EClass");
        $getPath->setReturn("string");
        $pathMatch = $getPath->addMatch('$obj->getEType()', null, true);
        $pathMatch->setDefault("''");
        foreach ($this->writtenClasses() as $class) {
            $eType = $this->eTypeOf($class);
            $typeMatch->addMatchArm($eType, self::quote(RdfNames::typeURI($class)));
            $key = $class->findKeyAttribute();
            if ($key !== null) {
                $keyMatch->addMatchArm($eType, "\$obj->" . PhpHelper::getMethodName("get", $key) . "()");
                $path = self::nearest($class, fn(EClassType $c) => RdfNames::pathOf($c) !== null);
                if ($path !== null) {
                    $pathMatch->addMatchArm($eType, self::quote(RdfNames::pathOf($path)));
                }
            }
        }
        // getNamespaces()
        $getNamespaces = $classCode->at("methods.public")->addMethod("getNamespaces");
        $getNamespaces->setVisibility("public");
        $getNamespaces->setReturn("array");
        $items = [];
        foreach (RdfNames::namespacesOf($this) as $alias => $url) {
            $items[] = self::quote($alias) . " => " . self::quote($url);
        }
        $getNamespaces->addSentence("return [" . implode(", ", $items) . "]");
        // Place for static insert*Fields methods (added by ClassTypes)
        CodeView::link($classCode->at("methods.public")->addTextBlock(), "rdf-writer-insert-methods");
        // Place for static write*Record methods (added by RecordTypes)
        CodeView::link($classCode->at("methods.public")->addTextBlock(), "rdf-writer-record-methods");
        // Auto-register writer in RDFSerializer (after the class)
        $fileCode->addEmptyLine();
        $fileCode->addCommentLine("Auto-register writer");
        $fileCode->addString("RDFSerializer::getInstance()->addToWriters(new {$writerName}());");
    }

    /**
     * Generates the {PackageName}RDFReader class file.
     */
    private function generateReader(): void
    {
        $readerName = self::className($this, "Reader");
        $namespace = PhpHelper::getNamespace($this);
        $prefix = $this->getFullName();
        Log::info("Generating reader '{$readerName}' ...");
        $fileCode = CodeView::at("root")->addFile($readerName, $namespace);
        CodeView::link($fileCode, "rdf-reader-file");
        $fileCode->addUse("EasyRdf\\Resource");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\EClass");
        $fileCode->addUse(PhpHelper::CoreNamespace . "\\EResource");
        $fileCode->addUse(PhpHelper::RdfNamespace . "\\RDFReader");
        $fileCode->addUse(PhpHelper::RdfNamespace . "\\RDFDeserializer");
        $fileCode->addUse(PhpHelper::RdfNamespace . "\\RDFReadContext");
        $fileCode->addUse(PhpHelper::RdfNamespace . "\\ECoreRDFReader");
        $fileCode->addEmptyLine();
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($readerName);
        $classCode->setSuperclass("RDFReader");
        CodeView::link($classCode, "rdf-reader-class");
        $constructor = $classCode->at("methods.public")->addMethod("__construct");
        $constructor->setVisibility("public");
        $constructor->addSentence("parent::__construct()");
        $constructor->addSentence("\$this->setPrefix('{$prefix}')");
        // getTypes(): URI of the RDF type => eType of the classes that can be created
        $getTypes = $classCode->at("methods.public")->addMethod("getTypes");
        $getTypes->setVisibility("public");
        $getTypes->setReturn("array");
        $types = [];
        $parents = [];
        foreach ($this->writtenClasses() as $class) {
            if (!$class->isAbstract()) {
                $types[] = self::quote(RdfNames::typeURI($class)) . " => " . $this->eTypeOf($class);
            }
            $parent = $class->getParentClass();
            if ($parent !== null && $parent->getName() !== Std::ENameClass && $parent->isSerializable()) {
                $parents[] = $this->eTypeOf($class) . " => " . $this->eTypeOf($parent);
            }
        }
        $getTypes->addSentence("return [" . implode(", ", $types) . "]");
        $getParentTypes = $classCode->at("methods.public")->addMethod("getParentTypes");
        $getParentTypes->setVisibility("public");
        $getParentTypes->setReturn("array");
        $getParentTypes->addSentence("return [" . implode(", ", $parents) . "]");
        // readObject(): dispatches to the static extract*Fields methods
        $readObject = $classCode->at("methods.public")->addMethod("readObject");
        $readObject->setVisibility("public");
        $readObject->addParameter("obj", "EClass");
        $readObject->addParameter("node", "Resource");
        $readObject->addParameter("ctx", "RDFReadContext");
        $readObject->setReturn("void");
        /** @var PhpMatch $readMatch */
        $readMatch = $readObject->addMatch('$obj->getEType()');
        $readMatch->setDefault("throw new \\RuntimeException(\"Unknown eType: {\$obj->getEType()}\")");
        CodeView::link($readMatch, "rdf-reader-match");
        // resolveReferences(): dispatches to the static resolve*References methods
        $resolveRefs = $classCode->at("methods.public")->addMethod("resolveReferences");
        $resolveRefs->setVisibility("public");
        $resolveRefs->addParameter("obj", "EClass");
        $resolveRefs->addParameter("eResource", "EResource");
        $resolveRefs->addParameter("deserializer", "RDFDeserializer");
        $resolveRefs->setReturn("void");
        /** @var PhpMatch $resolveMatch */
        $resolveMatch = $resolveRefs->addMatch('$obj->getEType()');
        $resolveMatch->setDefault("throw new \\RuntimeException(\"Unknown eType: \" . \$obj->getEType())");
        CodeView::link($resolveMatch, "rdf-resolve-match");
        CodeView::link($classCode->at("methods.public")->addTextBlock(), "rdf-reader-extract-methods");
        CodeView::link($classCode->at("methods.public")->addTextBlock(), "rdf-reader-resolve-methods");
        CodeView::link($classCode->at("methods.public")->addTextBlock(), "rdf-reader-record-methods");
        // Auto-register reader in RDFDeserializer (after the class)
        $fileCode->addEmptyLine();
        $fileCode->addCommentLine("Auto-register reader");
        $fileCode->addString("RDFDeserializer::getInstance()->registerReader(new {$readerName}());");
    }
}
