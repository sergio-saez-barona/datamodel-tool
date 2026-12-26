<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\AppSupport\Support\Facades\Log;

trait EReferenceListValueOperations
{

    /* Operations */

    /**
     * Operation generateText
     * @return string
     */
    function generateText(): string
    {
        $items = [];
        foreach ($this->getValues() as $value) {
            $items[] = $value->generateText();
        }
        return "[ " . implode(", ", $items) . " ]";
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        foreach ($this->getValues() as $value) {
            $value->semanticCheck($container);
        }
    }


}

