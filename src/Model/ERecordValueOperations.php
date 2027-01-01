<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Input\CdmlParser;

trait ERecordValueOperations
{

    /* Operations */

    /**
     * Operation generateText
     * @return string
     */
    function generateText(): string
    {
        $inits = [];
        foreach ($this->getAttributeInits() as $init) {
            $inits[] = $init->getName() . " = " . $init->getExpression()->generateText();
        }
        return "{ " . implode(", ", $inits) . " }";
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        if (!($container instanceof ERecordType)) {
            CdmlParser::error($this, "Container '{$container->getFullName()}' has an invalid type.\n".
                "   A data type is expected");
        }

        foreach ($this->getAttributeInits() as $attributeInit) {
            $attributeInit->semanticCheck($container);
        }
    }

}

