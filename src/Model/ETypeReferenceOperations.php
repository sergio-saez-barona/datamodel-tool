<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Input\CdmlParser;

trait ETypeReferenceOperations
{
    /* Derived methods */

    /**
     * Returns attribute #localName
     * @return string
     */
    public function getLocalName(): string
    {
        return "{$this->getPackageAlias()}::{$this->getName()}";
    }

    /**
     * Returns attribute #fullName
     * @return string
     */
    public function getFullName(): string
    {
        return $this->getClassifier()->getFullName();
    }

    /* Operations */

    public function checkClassifierKind(int $kind): void
    {
        if ($this->getClassifier()->getKind() != $kind) {
            $actualKindName = ClassifierKind::convertClassifierKindToString[$this->getClassifier()->getKind()];
            $expectedKindName = ClassifierKind::convertClassifierKindToString[$kind];
            CdmlParser::error($this,
                "Unexpected type '{$this->getLocalName()}' ($actualKindName). Type of '$expectedKindName' kind is required");
        }
    }
}

