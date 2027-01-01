<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Contracts;

use Ssaezba\PhpFastCode\Contracts\PlaceHolderInterface;
use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\PhpFastCode\Core\View;

interface CodeViewInterface extends PlaceHolderInterface
{
    public function link(Node $node, string $name): View;
}