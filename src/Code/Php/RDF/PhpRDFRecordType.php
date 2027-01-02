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
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\PhpFastCode\Php\PhpMethod;

/**
 * A record is a blank node with the RDF type of the record and a property for each attribute
 */
class PhpRDFRecordType extends ERecordType implements CodeEntityInterface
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
        $dtName = PhpHelper::getRecordTypeName($this);
        Log::info("Generating RDF serialization for RecordType '{$dtName}' ...");
        $this->generateWriterMethod($dtName);
        $this->generateReaderMethod($dtName);
    }

    private function generateWriterMethod(string $dtName): void
    {
        $dtMethods = CodeView::getPlace("rdf-writer-record-methods", true);
        if ($dtMethods === null) {
            return;
        }
        $dtMethods->addEmptyLine();
        $dtMethods->addCommentBlock("Writes the RecordType {$dtName} as a blank node.", true);
        /** @var PhpMethod $method */
        $method = $dtMethods->addMethod("write{$dtName}Record");
        $method->setVisibility("public");
        $method->setStatic(true);
        $method->addParameter("obj", "{$dtName}");
        $method->addParameter("ctx", "RDFWriteContext");
        $method->setReturn("Resource");
        $method->addSentence("\$node = \$ctx->newRecord('" . addcslashes(RdfNames::typeURI($this), "'\\") . "')");
        foreach ($this->getAttributes() as $attribute) {
            if (PhpRDFAttribute::isWritten($attribute)) {
                $attribute->writeInto($method);
            }
        }
        $method->addSentence("return \$node");
    }

    private function generateReaderMethod(string $dtName): void
    {
        $dtMethods = CodeView::getPlace("rdf-reader-record-methods", true);
        if ($dtMethods === null) {
            return;
        }
        $dtMethods->addEmptyLine();
        $dtMethods->addCommentBlock("Reads the RecordType {$dtName} from a blank node.", true);
        /** @var PhpMethod $method */
        $method = $dtMethods->addMethod("read{$dtName}Record");
        $method->setVisibility("public");
        $method->setStatic(true);
        $method->addParameter("node", "Resource");
        $method->addParameter("ctx", "RDFReadContext");
        $method->setReturn("{$dtName}");
        $method->addSentence("\$obj = {$dtName}::create()");
        foreach ($this->getAttributes() as $attribute) {
            if (PhpRDFAttribute::isWritten($attribute)) {
                $attribute->readInto($method);
            }
        }
        $method->addSentence("\$ctx->finish(\$node)");
        $method->addSentence("return \$obj");
    }
}
