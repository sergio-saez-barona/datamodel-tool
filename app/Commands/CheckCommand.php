<?php

namespace App\Commands;

use App\Console;
use ItiCps\Console\Flag;
use ItiCps\Console\OptionList;
use ItiCps\Console\Terminal;
use ItiCps\Support\Facades\Cache;
use ItiCps\Support\Facades\Log;

class CheckCommand extends BaseCommand
{
    /**
     * CheckCommand constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->setName("check");
        $this->setDescription("Checks that the input file is a correct IDML specification");
        $this->setUsage("check [options]");
    }

    /**
     * @inheritDoc
     */
    public function boot(): void
    {
        parent::boot();

        $debugOpt = new Flag("debug", "d");
        $debugOpt->setDescription("Activates debug info about the parsed tokens");
        $this->getOptionList()->addOption($debugOpt);
    }

    /**
     * @inheritDoc
     */
    public function execute(): void
    {
        parent::execute();

        foreach ($this->getActualArguments() as $inputFile) {

            $baseName = basename($inputFile);

            if (Cache::isset($baseName)) {
                Terminal::println("\nIDML specification from '{$baseName}' has already been checked", Terminal::Blue);
            } else {
                $specification = $this->parseInputFile($inputFile, true);

                if (is_null($specification)) {
                    Log::critical("Parse of file '$inputFile' has failed!");
                }

                unset($specification);
            }
        }
    }
}