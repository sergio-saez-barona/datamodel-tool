<?php

/**
 * @file ETypeReferenceOperations.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 *
 * @brief
 *     ETypeReference EClass user operations implementation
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

