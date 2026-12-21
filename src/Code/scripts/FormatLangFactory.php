<?php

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
