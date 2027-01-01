<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\LANG\FORMAT;

use Ssaezba\DataModel\Input\ModelFactory;
use Ssaezba\DataModel\Input\ModelObject;

class FACTORY_CLASS
{
    private static array $classes = [
        // LIST
    ];

    public static function updateFactory(ModelFactory $modelFactory): void
    {
        $modelFactory->updateFactory(self::$classes);
    }
}
