<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Facades;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\PhpFastCode\Core\View;
use Ssaezba\DataModel\Contracts\CodeViewInterface;
use Ssaezba\AppSupport\Support\Facades\Facade;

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