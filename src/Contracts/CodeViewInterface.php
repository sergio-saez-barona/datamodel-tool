<?php

namespace Ssaezba\DataModel\Contracts;

use Ssaezba\PhpFastCode\Contracts\PlaceHolderInterface;
use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\PhpFastCode\Core\View;

interface CodeViewInterface extends PlaceHolderInterface
{
    public function link(Node $node, string $name): View;
}