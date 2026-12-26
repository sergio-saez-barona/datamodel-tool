<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\ETypeExpressionValue;

class AdaTypeExpressionValue extends ETypeExpressionValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = AdaHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = '"' . $this->getValue() . '"';
        $code->addSentence("{$target}.{$methodName} ({$value})");
    }
}
