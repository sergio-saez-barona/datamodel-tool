<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php\RDF;

use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Code\RdfNames;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\ReferenceResolution;
use Ssaezba\DataModel\Model\SingleCardinality;

/**
 * The property of a reference:
 *
 * | Reference                              | Written as                                            | Read as                                       |
 * |----------------------------------------|-------------------------------------------------------|-----------------------------------------------|
 * | containment                            | link to the node of the contained object              | the object, with its fields read              |
 * | normal and owner                       | link to the object, that must be in the document      | pending, resolved when all objects exist      |
 * | lazy, volatile and remote              | link to the URI of the identifier it keeps            | the URI is kept without resolving it          |
 *
 * The inverse end of a bidirectional reference and the refinements are not written.
 */
class PhpRDFReference extends EReference implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * True if the reference is written: it is not transient, derived, a refinement or the inverse end of a relation
     */
    public static function isWritten(EReference $reference): bool
    {
        $inverse = !empty($reference->getTarget()) && $reference->getRelationKind() === ReferenceRelationship::Normal;
        return !$reference->isTransient() && !$reference->isDerived() && !$inverse && !$reference->isRefinement();
    }

    public function generateCode(): void
    {
        if (!self::isWritten($this)) {
            return;
        }
        $containerName = PhpHelper::getClassName($this->getContainer());
        $this->generateWriterCode($containerName);
        $this->generateReaderCode($containerName);
    }

    private function generateWriterCode(string $containerName): void
    {
        $writerMethod = CodeView::getPlace("rdf-writer-insert-{$containerName}", true);
        if ($writerMethod === null) {
            return;
        }
        $property = RdfNames::propertyURI($this);
        $getter = PhpHelper::getMethodName("get", $this);
        $single = $this->getCardinality()->getKind() === CardinalityKind::Single;
        if ($this->getResolutionKind() !== ReferenceResolution::Immediate) {
            // The identifier it keeps is written, and nothing is resolved
            $remote = $this->getResolutionKind() === ReferenceResolution::Remote ? "true" : "false";
            $getRefs = PhpHelper::getRefMethodName("get", $this);
            if ($single) {
                $writerMethod->addSentence("\$_ref = \$obj->{$getRefs}()");
                $writerMethod->addSentence("\$ctx->linkDeferred(\$node, '{$property}', \$obj, \$_ref !== '' ? \$_ref : \$obj->{$getter}(), {$remote})");
            } else {
                $writerMethod->addSentence("\$_refs = \$obj->{$getRefs}()");
                $writerMethod->addSentence("\$ctx->linkDeferredList(\$node, '{$property}', \$obj, \$_refs !== [] ? \$_refs : array_values(\$obj->{$getter}()), {$remote})");
            }
            return;
        }
        $call = $this->getRelationKind() === ReferenceRelationship::Containment ? "writeChild" : "link";
        if ($single) {
            $writerMethod->addSentence("\$ctx->{$call}(\$node, '{$property}', \$obj->{$getter}())");
        } else {
            $forCode = $writerMethod->addForEach("\$obj->{$getter}()", "\$_ref");
            $forCode->addSentence("\$ctx->{$call}(\$node, '{$property}', \$_ref)");
        }
    }

    private function generateReaderCode(string $containerName): void
    {
        $readerMethod = CodeView::getPlace("rdf-reader-extract-{$containerName}", true);
        if ($readerMethod === null) {
            return;
        }
        $refName = $this->getName();
        $property = RdfNames::propertyURI($this);
        $single = $this->getCardinality()->getKind() === CardinalityKind::Single;
        if ($this->getResolutionKind() !== ReferenceResolution::Immediate) {
            if ($single) {
                $readerMethod->addSentence("\$_uri = \$ctx->target(\$node, '{$property}')");
                $ifCode = $readerMethod->addIf("\$_uri !== null");
                $ifCode->addSentence("\$obj->" . PhpHelper::getRefMethodName("set", $this) . "(\$_uri)");
            } else {
                $forCode = $readerMethod->addForEach("\$ctx->targets(\$node, '{$property}')", "\$_uri");
                $forCode->addSentence("\$obj->" . PhpHelper::getRefMethodName("add", $this) . "(\$_uri)");
            }
            return;
        }
        $setter = PhpHelper::getMethodName("set", $this);
        $adder = PhpHelper::getMethodName("add", $this);
        if ($this->getRelationKind() === ReferenceRelationship::Containment) {
            // The contained objects are read before they are added: the index of a map can be one of their attributes
            if ($single) {
                $readerMethod->addSentence("\$_child = \$ctx->child(\$node, '{$property}')");
                $ifCode = $readerMethod->addIf("\$_child !== null");
                $ifCode->addSentence("\$obj->{$setter}(\$_child)");
            } else {
                $forCode = $readerMethod->addForEach("\$ctx->children(\$node, '{$property}')", "\$_child");
                $forCode->addSentence("\$obj->{$adder}(\$_child)");
            }
            return;
        }
        // Normal and owner references: the targets are pending until all the objects exist. A map is read as an array
        // (the keys are calculated from the index when the object is added)
        $key = "\$obj->getEId() . '#{$refName}'";
        $resolveMethod = CodeView::getPlace("rdf-reader-resolve-{$containerName}", true);
        if ($single) {
            $readerMethod->addSentence("\$_uri = \$ctx->target(\$node, '{$property}')");
            $ifCode = $readerMethod->addIf("\$_uri !== null");
            $ifCode->addSentence("\$ctx->deserializer->addSingleReference({$key}, \$_uri)");
            if ($resolveMethod === null) {
                return;
            }
            /** @var SingleCardinality $cardinality */
            $cardinality = $this->getCardinality();
            if ($cardinality->isRequired()) {
                $resolveMethod->addSentence("\$_reference = \$deserializer->getSingleReference({$key}, true)");
                $resolveMethod->addSentence("\$obj->{$setter}(\$deserializer->resolveReference(\$_reference->getReferenceValue(), true))");
            } else {
                $resolveMethod->addSentence("\$_reference = \$deserializer->getSingleReference({$key}, false)");
                $ifRef = $resolveMethod->addIf("\$_reference !== null");
                $ifRef->addSentence("\$obj->{$setter}(\$deserializer->resolveReference(\$_reference->getReferenceValue(), true))");
            }
            return;
        }
        $forCode = $readerMethod->addForEach("\$ctx->targets(\$node, '{$property}')", "\$_uri");
        $forCode->addSentence("\$ctx->deserializer->addArrayReference({$key}, \$_uri)");
        if ($resolveMethod !== null) {
            $resolveMethod->addCommentLine("Resolve the references of {$refName}");
            $resolveMethod->addSentence("\$_references = \$deserializer->getArrayReferences({$key}, false)");
            $forResolve = $resolveMethod->addForEach("\$_references?->getArrayReferenceValues() ?? []", "\$_targetURI");
            $forResolve->addSentence("\$obj->{$adder}(\$deserializer->resolveReference(\$_targetURI, true))");
        }
    }
}
