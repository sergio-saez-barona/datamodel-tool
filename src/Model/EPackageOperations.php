<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\DataModel\Code\RdfNames;
use Ssaezba\DataModel\Code\ReservedWords;
use Ssaezba\DataModel\Input\CdmlParser;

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

        // Each name of the path of the package is a namespace, or an Ada package
        if (!is_null($message = ReservedWords::checkPackage([...$this->getParents(), $this->getName()]))) {
            CdmlParser::error($this, $message);
        }

        // The annotations of the RDF serialization (a package that does not use them is not checked)
        RdfNames::check($this);
        foreach ($this->getTypes() as $type) {
            // A name that is a reserved word of the language of the generated code would generate invalid code
            if (!is_null($found = ReservedWords::check($type))) {
                CdmlParser::error($found[0], $found[1]);
            }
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

