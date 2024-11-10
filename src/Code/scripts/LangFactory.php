<?php

namespace ItiCps\Idmt\Code\LANG;

use ItiCps\Idmt\Input\ModelFactory;
use ItiCps\Idmt\Input\ModelObject;

class FACTORY_CLASS extends ModelFactory
{
    private array $classes = [
        // LIST
    ];

    public function __construct()
    {
        parent::__construct($this->classes);
    }
}