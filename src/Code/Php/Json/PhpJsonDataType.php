<?php

namespace ItiCps\Idmt\Code\Php\Json;

use ItiCps\Code\Php\PhpMethod;
use ItiCps\Idmt\Code\Php\PhpHelper;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Facades\CodeView;
use ItiCps\Idmt\Model\EBasicType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Support\Facades\Log;

class PhpJsonDataType extends EDataType implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        if ($this->isTransient()) {
            return;
        }

        $dtName = PhpHelper::getDataTypeName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        Log::info("Generating JSON serialization for DataType '{$dtName}' ...");

        // Writer: generate write{DataType}_DT method
        $this->generateWriterMethod($dtName, $namespace);

        // Reader: generate read{DataType}_DT method
        $this->generateReaderMethod($dtName, $namespace);
    }

    private function generateWriterMethod(string $dtName, string $namespace): void
    {
        $dtMethods = CodeView::getPlace("writer-dt-methods", true);
        if ($dtMethods === null) return;

        $dtMethods->addEmptyLine();
        $dtMethods->addCommentBlock("Serializes DataType {$dtName} to JSON array.", true);

        /** @var PhpMethod $method */
        $method = $dtMethods->addMethod("write{$dtName}_DT");
        $method->setVisibility("public");
        $method->setStatic(true);
        $method->addParameter("obj", "{$dtName}");
        $method->setReturn("array");

        $method->addSentence("\$json = []");

        // Iterate attributes of the DataType
        foreach ($this->getAttributes() as $attribute) {
            if ($attribute->isTransient()) continue;

            $attrName = $attribute->getName();
            $getterName = PhpHelper::getMethodName("get", $attribute);
            $classifier = $attribute->getType()->getClassifier();

            if ($classifier instanceof EBasicType) {
                $putMethod = "put" . $classifier->getName();
                $method->addSentence("ECoreJSONWriter::{$putMethod}(\$json, '{$attrName}', \$obj->{$getterName}())");
            } elseif ($classifier instanceof EEnumType) {
                $enumName = PhpHelper::getEnumName($classifier);
                $enumNamespace = PhpHelper::getNamespace($classifier->getPackage());
                $method->addSentence("ECoreJSONWriter::putEString(\$json, '{$attrName}', \\{$enumNamespace}\\{$enumName}::toString(\$obj->{$getterName}()))");
            } elseif ($classifier instanceof EDataType) {
                $nestedDtName = PhpHelper::getDataTypeName($classifier);
                $method->addSentence("ECoreJSONWriter::putJsonObject(\$json, '{$attrName}', self::write{$nestedDtName}_DT(\$obj->{$getterName}()))");
            }
        }

        $method->addSentence("return \$json");
    }

    private function generateReaderMethod(string $dtName, string $namespace): void
    {
        $dtMethods = CodeView::getPlace("reader-dt-methods", true);
        if ($dtMethods === null) return;

        $dtMethods->addEmptyLine();
        $dtMethods->addCommentBlock("Deserializes DataType {$dtName} from JSON array.", true);

        /** @var PhpMethod $method */
        $method = $dtMethods->addMethod("read{$dtName}_DT");
        $method->setVisibility("public");
        $method->setStatic(true);
        $method->addParameter("data", "array");
        $method->setReturn("{$dtName}");

        $method->addSentence("\$obj = {$dtName}::create()");

        // Iterate attributes of the DataType
        foreach ($this->getAttributes() as $attribute) {
            if ($attribute->isTransient()) continue;

            $attrName = $attribute->getName();
            $setterName = PhpHelper::getMethodName("set", $attribute);
            $classifier = $attribute->getType()->getClassifier();

            $ifCode = $method->addIf("array_key_exists('{$attrName}', \$data)");

            if ($classifier instanceof EBasicType) {
                $getMethod = "get" . $classifier->getName();
                $ifCode->addSentence("\$obj->{$setterName}(ECoreJSONReader::{$getMethod}(\$data, '{$attrName}'))");
            } elseif ($classifier instanceof EEnumType) {
                $enumName = PhpHelper::getEnumName($classifier);
                $enumNamespace = PhpHelper::getNamespace($classifier->getPackage());
                $ifCode->addSentence("\$obj->{$setterName}(\\{$enumNamespace}\\{$enumName}::toEnum(\$data['{$attrName}']))");
            } elseif ($classifier instanceof EDataType) {
                $nestedDtName = PhpHelper::getDataTypeName($classifier);
                $ifCode->addSentence("\$obj->{$setterName}(self::read{$nestedDtName}_DT(\$data['{$attrName}']))");
            }
        }

        $method->addSentence("return \$obj");
    }
}
