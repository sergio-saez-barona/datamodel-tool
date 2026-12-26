<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\App\Commands;

use Ssaezba\AppSupport\Support\Facades\Config;

class CppCommand extends GenerateCommand
{

    public function __construct()
    {
        parent::__construct();

        $this->setName("c++");
        $this->setDescription("Generates C++ code from an CDML description files");
        $this->setUsage("c++ [options]");
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadOptions(Config::get("console.c++.defs"));
        $this->loadFlags(Config::get("console.c++.flags"));
    }

    public function execute(): void
    {
        $this->setLang("c++");

        $this->setRootDirectory("cpp");

        parent::execute();

        $this->dumpOutput();
    }

}
