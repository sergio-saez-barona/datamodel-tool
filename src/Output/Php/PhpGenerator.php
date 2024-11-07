<?php

namespace ItiCps\Idmt\Output\Php;

use ItiCps\Contracts\Config;
use ItiCps\Idmt\Output\CodeGenerator;
use ItiCps\Utilities\Str;

class PhpGenerator extends CodeGenerator
{

    public function run(Config $config)
    {
        // TODO: Implement run() method.
    }

    protected function convertDirectoryName(string $dirname): string
    {
        return ucfirst($dirname);
    }
}