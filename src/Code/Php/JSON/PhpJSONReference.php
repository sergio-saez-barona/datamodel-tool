<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php\JSON;

use Ssaezba\DataModel\Model\SingleCardinality;

use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpJSONReference extends EReference implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Skip transient references
        if ($this->isTransient()) {
            return;
        }

        // Skip inverse references (Normal with target = bidirectional inverse)
        if ($this->isInverseReference()) {
            return;
        }
        // Skip refinements: they are a typed view of the refined reference, which is serialized (or not) by itself
        if ($this->isRefinement()) {
            return;
        }

        $refName = $this->getName();
        $containerName = PhpHelper::getClassName($this->getContainer());
        $getterName = PhpHelper::getMethodName("get", $this);
        $setterName = PhpHelper::getMethodName("set", $this);
        $cardinalityKind = $this->getCardinality()->getKind();
        $relationKind = $this->getRelationKind();

        // Writer
        $this->generateWriterCode($refName, $containerName, $getterName, $cardinalityKind, $relationKind);

        // Reader
        $this->generateReaderCode($refName, $containerName, $setterName, $cardinalityKind, $relationKind);
    }

    /**
     * A reference is an inverse (should be omitted) if:
     * - It has a target defined, AND
     * - Its relationKind is Normal
     */
    private function isInverseReference(): bool
    {
        return !empty($this->getTarget()) && $this->getRelationKind() === ReferenceRelationship::Normal;
    }

    private function generateWriterCode(string $refName, string $containerName, string $getterName, int $cardinalityKind, int $relationKind): void
    {
        $writerMethod = CodeView::getPlace("writer-insert-{$containerName}", true);
        if ($writerMethod === null) return;

        $isContainment = ($relationKind === ReferenceRelationship::Containment);

        if ($cardinalityKind === CardinalityKind::Single) {
            if ($isContainment) {
                // Containment: serialize inline via serializer
                $writerMethod->addSentence("ECoreJSONWriter::putEObject(\$json, '{$refName}', \$obj->{$getterName}(), \$serializer)");
            } else {
                // Owner/Normal: serialize eId
                $writerMethod->addSentence("ECoreJSONWriter::putEReference(\$json, '{$refName}', \$obj->{$getterName}())");
            }
        } elseif ($cardinalityKind === CardinalityKind::Array) {
            $writerMethod->addSentence("\$_arr = []");
            $forCode = $writerMethod->addForEach("\$obj->{$getterName}()", "\$_ref");
            if ($isContainment) {
                $forCode->addSentence("ECoreJSONWriter::addEObject(\$_arr, \$_ref, \$serializer)");
            } else {
                $forCode->addSentence("ECoreJSONWriter::addEReference(\$_arr, \$_ref)");
            }
            $writerMethod->addSentence("ECoreJSONWriter::putJSONArray(\$json, '{$refName}', \$_arr)");
        } elseif ($cardinalityKind === CardinalityKind::Map) {
            $writerMethod->addSentence("\$_map = []");
            $forCode = $writerMethod->addForEach("\$obj->{$getterName}()", "\$_key => \$_ref");
            if ($isContainment) {
                $forCode->addSentence("ECoreJSONWriter::putEObject(\$_map, \$_key, \$_ref, \$serializer)");
            } else {
                $forCode->addSentence("ECoreJSONWriter::putEReference(\$_map, \$_key, \$_ref)");
            }
            $writerMethod->addSentence("ECoreJSONWriter::putJSONObject(\$json, '{$refName}', \$_map)");
        }
    }

    private function generateReaderCode(string $refName, string $containerName, string $setterName, int $cardinalityKind, int $relationKind): void
    {
        $readerMethod = CodeView::getPlace("reader-extract-{$containerName}", true);
        if ($readerMethod === null) return;

        $resolveMethod = CodeView::getPlace("reader-resolve-{$containerName}", true);

        $isContainment = ($relationKind === ReferenceRelationship::Containment);
        $addMethod = PhpHelper::getMethodName("add", $this);

        if ($cardinalityKind === CardinalityKind::Single) {
            $ifCode = $readerMethod->addIf("array_key_exists('{$refName}', \$data) && \$data['{$refName}'] !== null");

            if ($isContainment) {
                // Containment: deserialize inline via deserializer
                $ifCode->addSentence("\$_child = \$deserializer->readObject(\$data['{$refName}'], \$strict)");
                $ifCode->addSentence("\$obj->{$setterName}(\$_child)");
            } else {
                // Owner/Normal: store eId for second pass
                $ifCode->addSentence("\$deserializer->addSingleReference(\$obj->getEId() . '#{$refName}', \$data['{$refName}'])");
            }
            $readerMethod->addSentence("\$processedKeys[] = '{$refName}'");

            // Resolve: only for non-containment
            if (!$isContainment && $resolveMethod !== null) {
                /** @var SingleCardinality $cardinality */
                $cardinality = $this->getCardinality();
                if ($cardinality->isRequired()) {
                    $resolveMethod->addSentence("\$_reference = \$deserializer->getSingleReference(\$obj->getEId() . '#{$refName}', true)");
                    $resolveMethod->addSentence("\$_target = \$deserializer->resolveReference(\$_reference->getReferenceValue(), true)");
                    $resolveMethod->addSentence("\$obj->{$setterName}(\$_target)");
                } else {
                    // Optional reference: it is pending only if it was not null
                    $resolveMethod->addSentence("\$_reference = \$deserializer->getSingleReference(\$obj->getEId() . '#{$refName}', false)");
                    $ifRef = $resolveMethod->addIf("!is_null(\$_reference)");
                    $ifRef->addSentence("\$_target = \$deserializer->resolveReference(\$_reference->getReferenceValue(), true)");
                    $ifRef->addSentence("\$obj->{$setterName}(\$_target)");
                }
            }            
        } elseif ($cardinalityKind === CardinalityKind::Array) {
            $ifCode = $readerMethod->addIf("array_key_exists('{$refName}', \$data)");

            if ($isContainment) {
                $forCode = $ifCode->addForEach("\$data['{$refName}']", "\$_val");
                $forCode->addSentence("\$_child = \$deserializer->readObject(\$_val, \$strict)");
                $forCode->addSentence("\$obj->{$addMethod}(\$_child)");
            } else {
                $forCode = $ifCode->addForEach("\$data['{$refName}']", "\$_val");
                $forCode->addSentence("\$deserializer->addArrayReference(\$obj->getEId() . '#{$refName}', \$_val)");
            }
            $readerMethod->addSentence("\$processedKeys[] = '{$refName}'");

            // Resolve: only for non-containment arrays
            if (!$isContainment && $resolveMethod !== null) {
                $resolveMethod->addCommentLine("Resolve array references for {$refName}");
                // An empty collection has no pending references
                $resolveMethod->addSentence("\$_references = \$deserializer->getArrayReferences(\$obj->getEId() . '#{$refName}', false)");
                $forCode = $resolveMethod->addForEach("\$_references?->getArrayReferenceValues() ?? []", "\$_targetEId");
                $forCode->addSentence("\$_target = \$deserializer->resolveReference(\$_targetEId, true)");
                $forCode->addSentence("\$obj->{$addMethod}(\$_target)");
            }
        } elseif ($cardinalityKind === CardinalityKind::Map) {
            $ifCode = $readerMethod->addIf("array_key_exists('{$refName}', \$data)");

            if ($isContainment) {
                $forCode = $ifCode->addForEach("\$data['{$refName}']", "\$_key => \$_val");
                $forCode->addSentence("\$_child = \$deserializer->readObject(\$_val, \$strict)");
                $forCode->addSentence("\$obj->{$addMethod}(\$_child, \$_key)");
            } else {
                $forCode = $ifCode->addForEach("\$data['{$refName}']", "\$_key => \$_val");
                $forCode->addSentence("\$deserializer->addMapReference(\$obj->getEId() . '#{$refName}', \$_key, \$_val)");
            }
            $readerMethod->addSentence("\$processedKeys[] = '{$refName}'");

            // Resolve: only for non-containment maps
            if (!$isContainment && $resolveMethod !== null) {
                $resolveMethod->addCommentLine("Resolve map references for {$refName}");
                // An empty collection has no pending references
                $resolveMethod->addSentence("\$_references = \$deserializer->getMapReferences(\$obj->getEId() . '#{$refName}', false)");
                $forCode = $resolveMethod->addForEach("\$_references?->getMapReferenceValues() ?? []", "\$_mapKey => \$_targetEId");
                $forCode->addSentence("\$_target = \$deserializer->resolveReference(\$_targetEId, true)");
                $forCode->addSentence("\$obj->{$addMethod}(\$_target, \$_mapKey)");
            }
        }
    }
}
