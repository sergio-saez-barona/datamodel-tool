<?php

namespace ItiCps\Idmt\Facades;

use ItiCps\Code\Core\Node;
use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeViewInterface;
use ItiCps\Support\Facades\Facade;

/**
 * Code View
 * @method static Node at(string $name)
 * @method static Node|null getPlace(string $name, bool $ignoreError = false)
 * @method static void setPlace(Node $node, string $name, bool $modifyPlaceName = true)
 * @method static View link(Node $node, string $name, bool $overwrite = true)
 */
class CodeView extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return CodeViewInterface::class;
    }
}