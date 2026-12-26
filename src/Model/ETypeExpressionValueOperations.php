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
use Ssaezba\DataModel\Support\Std;
use Ssaezba\AppSupport\Support\Facades\Log;

trait ETypeExpressionValueOperations
{

    /* Operations */

    function getValue(): string
    {
        return $this->getType()->getClassifier()->getClassifierEType();
    }

    /**
     * Operation generateText
     * @return string
     */
    function generateText(): string
    {
        return "@" . $this->getType()->getName();
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        if (!($container instanceof EBasicType)) {
            CdmlParser::error($this, "Container '{$container->getFullName()}' has an invalid type.\n".
                "   Basic type expected");
        }

        if ($container->getFullName() != Std::EString) {
            CdmlParser::error($this, "Container '{$container->getFullName()}' has an invalid type.\n".
                "   ". Std::EString ." is expected");
        }
    }

}

