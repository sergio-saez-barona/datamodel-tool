<?php

/**
 * @file EPackageOperations.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 *
 * @brief
 *     EPackage EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EPackageOperations
{
    /* Derived methods */

    /**
     * Returns attribute #path
     * @return string
     */
    public function getPath(): string
    {
        return implode(".", $this->getParents());
    }

    /**
     * Returns attribute #fullName
     * @return string
     */
    public function getFullName(): string
    {
        $path = $this->getPath();

        return (!empty($path)) ? "{$path}.{$this->getName()}" : $this->getName();
    }

    /* Operations */

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        Log::info("Checking package '{$this->getFullName()}'... ");
        Log::incTab();

        foreach ($this->getTypes() as $type) {
            $type->semanticCheck();
        }

        Log::decTab();
        Log::info("... package '{$this->getFullName()}' OK!");
    }

    function generateText(bool $includeMembers): string
    {
        $text = "package " . $this->getFullName();

        if ($this->isTransient()) {
            $text .= " is transient";
        }

        if ($includeMembers) {
            $text .= " {\n";
            foreach ($this->getTypes() as $type) {
                $text .= "    " . $type->generateText(false) . ";\n";
            }
            $text .= "}";
        }

        return $text;
    }

}

