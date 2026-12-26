<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php\JSON;

use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpJSONAttribute extends EAttribute implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Skip transient attributes
        if ($this->isTransient()) {
            return;
        }

        $attrName = $this->getName();
        $classifier = $this->getType()->getClassifier();
        $containerName = PhpHelper::getClassName($this->getContainer());
        $cardinalityKind = $this->getCardinality()->getKind();

        // Writer: insert attribute serialization
        $this->generateWriterCode($attrName, $classifier, $containerName, $cardinalityKind);

        // Reader: insert attribute deserialization
        $this->generateReaderCode($attrName, $classifier, $containerName, $cardinalityKind);
    }

    private function generateWriterCode(string $attrName, $classifier, string $containerName, int $cardinalityKind): void
    {
        $writerMethod = CodeView::getPlace("writer-insert-{$containerName}", true);
        if ($writerMethod === null) return;

        $getterName = PhpHelper::getMethodName("get", $this);
        if ($classifier instanceof EBasicType) {
            $addMethod = "add" . $classifier->getName();
            $putMethod = "put" . $classifier->getName();

            if ($cardinalityKind === CardinalityKind::Single) {
                $writerMethod->addSentence("ECoreJSONWriter::{$putMethod}(\$json, '{$attrName}', \$obj->{$getterName}())");
            } elseif ($cardinalityKind === CardinalityKind::Array) {
                $writerMethod->addSentence("\$_arr = []");
                $forCode = $writerMethod->addForEach("\$obj->{$getterName}()", "\$_val");
                $forCode->addSentence("ECoreJSONWriter::{$addMethod}(\$_arr, \$_val)");
                $writerMethod->addSentence("ECoreJSONWriter::putJSONArray(\$json, '{$attrName}', \$_arr)");
            } elseif ($cardinalityKind === CardinalityKind::Map) {
                $writerMethod->addSentence("\$_map = []");
                $forCode = $writerMethod->addForEach("\$obj->{$getterName}()", "\$_key => \$_val");
                $forCode->addSentence("ECoreJSONWriter::{$putMethod}(\$_map, \$_key, \$_val)");
                $writerMethod->addSentence("ECoreJSONWriter::putJSONObject(\$json, '{$attrName}', \$_map)");
            }
        } elseif ($classifier instanceof EEnumType) {
            $enumName = PhpHelper::getEnumName($classifier);
            $enumNamespace = PhpHelper::getNamespace($classifier->getPackage());

            if ($cardinalityKind === CardinalityKind::Single) {
                $writerMethod->addSentence("ECoreJSONWriter::putEString(\$json, '{$attrName}', \\{$enumNamespace}\\{$enumName}::toString(\$obj->{$getterName}()))");
            } elseif ($cardinalityKind === CardinalityKind::Array) {
                $writerMethod->addSentence("\$_arr = []");
                $forCode = $writerMethod->addForEach("\$obj->{$getterName}()", "\$_val");
                $forCode->addSentence("ECoreJSONWriter::addEString(\$_arr, \\{$enumNamespace}\\{$enumName}::toString(\$_val))");
                $writerMethod->addSentence("ECoreJSONWriter::putJSONArray(\$json, '{$attrName}', \$_arr)");
            } elseif ($cardinalityKind === CardinalityKind::Map) {
                $writerMethod->addSentence("\$_map = []");
                $forCode = $writerMethod->addForEach("\$obj->{$getterName}()", "\$_key => \$_val");
                $forCode->addSentence("ECoreJSONWriter::putEString(\$_map, \$_key, \\{$enumNamespace}\\{$enumName}::toString(\$_val))");
                $writerMethod->addSentence("ECoreJSONWriter::putJSONObject(\$json, '{$attrName}', \$_map)");
            }
        } elseif ($classifier instanceof ERecordType) {
            $dtName = PhpHelper::getRecordTypeName($classifier);

            if ($cardinalityKind === CardinalityKind::Single) {
                $writerMethod->addSentence("ECoreJSONWriter::putJSONObject(\$json, '{$attrName}', self::write{$dtName}Record(\$obj->{$getterName}()))");
            } elseif ($cardinalityKind === CardinalityKind::Array) {
                $writerMethod->addSentence("\$_arr = []");
                $forCode = $writerMethod->addForEach("\$obj->{$getterName}()", "\$_val");
                $forCode->addSentence("ECoreJSONWriter::addJSONObject(\$_arr, self::write{$dtName}Record(\$_val))");
                $writerMethod->addSentence("ECoreJSONWriter::putJSONArray(\$json, '{$attrName}', \$_arr)");
            } elseif ($cardinalityKind === CardinalityKind::Map) {
                $writerMethod->addSentence("\$_map = []");
                $forCode = $writerMethod->addForEach("\$obj->{$getterName}()", "\$_key => \$_val");
                $forCode->addSentence("ECoreJSONWriter::putJSONObject(\$_map, \$_key, self::write{$dtName}Record(\$_val))");
                $writerMethod->addSentence("ECoreJSONWriter::putJSONObject(\$json, '{$attrName}', \$_map)");
            }
        }
    }

    private function generateReaderCode(string $attrName, $classifier, string $containerName, int $cardinalityKind): void
    {
        $setterName = PhpHelper::getMethodName("set", $this);
        $readerMethod = CodeView::getPlace("reader-extract-{$containerName}", true);
        if ($readerMethod === null) return;

        if ($classifier instanceof EBasicType) {
            $getMethod = "get" . $classifier->getName();

            if ($cardinalityKind === CardinalityKind::Single) {
                // get{Tipo} handles: exists check, strict error, default value
                $readerMethod->addSentence("\$obj->{$setterName}(ECoreJSONReader::{$getMethod}(\$data, '{$attrName}', \$strict))");
                $readerMethod->addSentence("\$processedKeys[] = '{$attrName}'");
            } elseif ($cardinalityKind === CardinalityKind::Array) {
                $addMethod = PhpHelper::getMethodName("add", $this);
                $ifCode = $readerMethod->addIf("array_key_exists('{$attrName}', \$data)");
                $forCode = $ifCode->addForEach("\$data['{$attrName}']", "\$_val");
                $forCode->addSentence("\$obj->{$addMethod}(\$_val)");
                $readerMethod->addSentence("\$processedKeys[] = '{$attrName}'");
            } elseif ($cardinalityKind === CardinalityKind::Map) {
                $addMethod = PhpHelper::getMethodName("add", $this);
                $ifCode = $readerMethod->addIf("array_key_exists('{$attrName}', \$data)");
                $forCode = $ifCode->addForEach("\$data['{$attrName}']", "\$_key => \$_val");
                $forCode->addSentence("\$obj->{$addMethod}(\$_val, \$_key)");
                $readerMethod->addSentence("\$processedKeys[] = '{$attrName}'");
            }
        } elseif ($classifier instanceof EEnumType) {
            $enumName = PhpHelper::getEnumName($classifier);
            $enumNamespace = PhpHelper::getNamespace($classifier->getPackage());

            if ($cardinalityKind === CardinalityKind::Single) {
                // Read string from JSON, convert to enum
                $ifCode = $readerMethod->addIf("array_key_exists('{$attrName}', \$data)");
                $ifCode->addSentence("\$obj->{$setterName}(\\{$enumNamespace}\\{$enumName}::toEnum(\$data['{$attrName}']))");
                $readerMethod->addSentence("\$processedKeys[] = '{$attrName}'");
            } elseif ($cardinalityKind === CardinalityKind::Array) {
                $addMethod = PhpHelper::getMethodName("add", $this);
                $ifCode = $readerMethod->addIf("array_key_exists('{$attrName}', \$data)");
                $forCode = $ifCode->addForEach("\$data['{$attrName}']", "\$_val");
                $forCode->addSentence("\$obj->{$addMethod}(\\{$enumNamespace}\\{$enumName}::toEnum(\$_val))");
                $readerMethod->addSentence("\$processedKeys[] = '{$attrName}'");
            }
        } elseif ($classifier instanceof ERecordType) {
            $dtName = PhpHelper::getRecordTypeName($classifier);

            if ($cardinalityKind === CardinalityKind::Single) {
                $ifCode = $readerMethod->addIf("array_key_exists('{$attrName}', \$data)");
                $ifCode->addSentence("\$obj->{$setterName}(self::read{$dtName}Record(\$data['{$attrName}']))");
                $readerMethod->addSentence("\$processedKeys[] = '{$attrName}'");
            } elseif ($cardinalityKind === CardinalityKind::Array) {
                $addMethod = PhpHelper::getMethodName("add", $this);
                $ifCode = $readerMethod->addIf("array_key_exists('{$attrName}', \$data)");
                $forCode = $ifCode->addForEach("\$data['{$attrName}']", "\$_val");
                $forCode->addSentence("\$obj->{$addMethod}(self::read{$dtName}Record(\$_val))");
                $readerMethod->addSentence("\$processedKeys[] = '{$attrName}'");
            }
        }
    }
}
