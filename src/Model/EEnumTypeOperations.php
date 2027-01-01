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

trait EEnumTypeOperations
{

    /* Operations */

    /**
     * Operation semanticCheck
     */
    function semanticCheck(): void
    {
        Log::info("Enum '{$this->getName()}'");

        /* To be implemented */
    }

    function generateText(bool $includeMembers): string
    {
        $text = "enum " . $this->getName();

        if ($includeMembers) {
            $text .= " {\n";
            $literals = [];
            foreach ($this->getLiterals() as $literal) {
                $entry = "    " . $literal->getName();
                if (!empty($literal->getLabel()) && $literal->getLabel() !== $literal->getName()) {
                    $entry .= ' as "' . $literal->getLabel() . '"';
                }
                if ($literal->getValue() != 0) {
                    $entry .= " = " . $literal->getValue();
                }
                $literals[] = $entry;
            }
            $text .= implode(",\n", $literals) . "\n}";
        }

        return $text;
    }

}

