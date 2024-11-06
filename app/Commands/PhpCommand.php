<?php

namespace App\Commands;

use App\Commands\GenerateCommand;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;

class PhpCommand extends GenerateCommand
{

    public function __construct()
    {
        parent::__construct();

        $this->setName("php");
        $this->setDescription("Generates PHP code from an IDML description files");
        $this->setUsage("php [options]");
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadOptions(Config::get("console.php.defs"));
        $this->loadFlags(Config::get("console.php.flags"));

    }

    public function execute(): void
    {
        $this->setLang("php");

        parent::execute();

        $this->dumpOutput();
    }


}