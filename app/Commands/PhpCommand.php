<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\App\Commands;

use Ssaezba\DataModel\App\Commands\GenerateCommand;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpCommand extends GenerateCommand
{

    public function __construct()
    {
        parent::__construct();

        $this->setName("php");
        $this->setDescription("Generates PHP code from an CDML description files");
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