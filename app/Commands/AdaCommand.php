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

class AdaCommand extends GenerateCommand
{

    public function __construct()
    {
        parent::__construct();

        $this->setName("ada");
        $this->setDescription("Generates Ada code from an CDML description files");
        $this->setUsage("ada [options]");
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadOptions(Config::get("console.ada.defs"));
        $this->loadFlags(Config::get("console.ada.flags"));
    }

    public function execute(): void
    {
        $this->setLang("ada");

        parent::execute();

        $this->dumpOutput();
    }

}
