<?php

namespace ItiCps\Idmt\Code\LANG;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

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
