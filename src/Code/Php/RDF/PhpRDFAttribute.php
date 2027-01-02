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
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\ERecordType;

/**
 * The property of an attribute. The code of the attributes of a class goes to the insert and extract methods of the
 * class, and the one of the attributes of a record to its write and read methods (writeInto() and readInto())
 */
class PhpRDFAttribute extends EAttribute implements CodeEntityInterface
{
    /** @var string[] Basic types that ECoreRDFWriter and ECoreRDFReader support */
    private const BasicTypes = ['EString', 'EBoolean', 'EByte', 'EUByte', 'EShort', 'EUShort', 'EInt', 'EUInt',
        'ELong', 'EULong', 'EFloat', 'EDouble'];

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * True if the attribute is written: it is not transient, derived or an alias (a view of an attribute of another object)
     */
    public static function isWritten(EAttribute $attribute): bool
    {
        return !$attribute->isTransient() && !$attribute->isDerived() && !$attribute->isAlias();
    }

    public function generateCode(): void
    {
        if (!self::isWritten($this)) {
            return;
        }
        $containerName = PhpHelper::getClassName($this->getContainer());
        $writerMethod = CodeView::getPlace("rdf-writer-insert-{$containerName}", true);
        if ($writerMethod !== null) {
            $this->writeInto($writerMethod);
        }
        $readerMethod = CodeView::getPlace("rdf-reader-extract-{$containerName}", true);
        if ($readerMethod !== null) {
            $this->readInto($readerMethod);
        }
    }

    /**
     * The call of the static method of the writer or reader of the package of a record
     */
    private function recordMethod(ERecordType $record, string $kind, string $method): string
    {
        if ($record->getPackage()->getFullName() === $this->getContainer()->getPackage()->getFullName()) {
            return "self::{$method}";
        }
        return "\\" . PhpHelper::getNamespace($record->getPackage()) . "\\"
            . PhpRDFPackage::className($record->getPackage(), $kind) . "::{$method}";
    }

    /**
     * Adds the code that writes the attribute to the node of the object or record ($obj, $node and $ctx)
     *
     * @param \Ssaezba\PhpFastCode\Php\PhpMethod|\Ssaezba\PhpFastCode\Core\TextBlock $code
     */
    public function writeInto($code): void
    {
        $name = $this->getName();
        $property = RdfNames::propertyURI($this);
        $classifier = $this->getType()->getClassifier();
        $getter = PhpHelper::getMethodName("get", $this);
        $single = $this->getCardinality()->getKind() === CardinalityKind::Single;
        if ($classifier instanceof EBasicType) {
            $type = $classifier->getName();
            $put = "ECoreRDFWriter::put('{$type}', \$node, '{$property}', %s)";
        } elseif ($classifier instanceof EEnumType) {
            $enum = "\\" . PhpHelper::getNamespace($classifier->getPackage()) . "\\" . PhpHelper::getEnumName($classifier);
            $put = "ECoreRDFWriter::putEnum(\$node, '{$property}', {$enum}::class, %s)";
        } elseif ($classifier instanceof ERecordType) {
            $record = PhpHelper::getRecordTypeName($classifier);
            $call = $this->recordMethod($classifier, "Writer", "write{$record}Record");
            $put = "\$ctx->addRecord(\$node, '{$property}', {$call}(%s, \$ctx))";
        } else {
            Log::critical("Attribute '{$name}': the type '{$this->getType()->getName()}' cannot be written in RDF");
            return;
        }
        if ($classifier instanceof EBasicType && !in_array($classifier->getName(), self::BasicTypes, true)) {
            Log::critical("Attribute '{$name}': the basic type '{$classifier->getName()}' cannot be written in RDF");
            return;
        }
        if ($single) {
            $code->addSentence(sprintf($put, "\$obj->{$getter}()"));
        } else {
            $forCode = $code->addForEach("\$obj->{$getter}()", "\$_val");
            $forCode->addSentence(sprintf($put, "\$_val"));
        }
    }

    /**
     * Adds the code that reads the attribute from the node of the object or record ($obj, $node and $ctx)
     *
     * @param \Ssaezba\PhpFastCode\Php\PhpMethod|\Ssaezba\PhpFastCode\Core\TextBlock $code
     */
    public function readInto($code): void
    {
        $property = RdfNames::propertyURI($this);
        $classifier = $this->getType()->getClassifier();
        $setter = PhpHelper::getMethodName("set", $this);
        $adder = PhpHelper::getMethodName("add", $this);
        $single = $this->getCardinality()->getKind() === CardinalityKind::Single;
        if ($classifier instanceof ERecordType) {
            $record = PhpHelper::getRecordTypeName($classifier);
            $call = $this->recordMethod($classifier, "Reader", "read{$record}Record");
            if ($single) {
                $code->addSentence("\$_record = \$ctx->record(\$node, '{$property}')");
                $ifCode = $code->addIf("\$_record !== null");
                $ifCode->addSentence("\$obj->{$setter}({$call}(\$_record, \$ctx))");
            } else {
                $forCode = $code->addForEach("\$ctx->records(\$node, '{$property}')", "\$_record");
                $forCode->addSentence("\$obj->{$adder}({$call}(\$_record, \$ctx))");
            }
            return;
        }
        if ($classifier instanceof EBasicType) {
            $type = $classifier->getName();
            $one = "ECoreRDFReader::getValue('{$type}', \$node, '{$property}', \$ctx)";
            $many = "ECoreRDFReader::getValues('{$type}', \$node, '{$property}', \$ctx)";
        } else {
            $enum = "\\" . PhpHelper::getNamespace($classifier->getPackage()) . "\\" . PhpHelper::getEnumName($classifier);
            $one = "ECoreRDFReader::getEnum({$enum}::class, \$node, '{$property}', \$ctx)";
            $many = "ECoreRDFReader::getEnums({$enum}::class, \$node, '{$property}', \$ctx)";
        }
        if ($single) {
            // An absent property leaves the value of the object (with strict it is an error)
            $ifCode = $code->addIf("\$ctx->expect(\$node, '{$property}')");
            $ifCode->addSentence("\$obj->{$setter}({$one})");
        } else {
            $forCode = $code->addForEach($many, "\$_val");
            $forCode->addSentence("\$obj->{$adder}(\$_val)");
        }
    }
}
