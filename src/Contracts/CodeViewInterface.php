<?php

namespace ItiCps\Idmt\Contracts;

use ItiCps\Code\Contracts\PlaceHolderInterface;
use ItiCps\Code\Core\Node;
use ItiCps\Code\Core\View;

interface CodeViewInterface extends PlaceHolderInterface
{
    public function link(Node $node, string $name): View;
}