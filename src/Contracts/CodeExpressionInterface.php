<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Contracts;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Model\EStructuralElement;

interface CodeExpressionInterface
{
    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void;
}