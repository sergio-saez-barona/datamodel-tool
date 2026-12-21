<?php

namespace App\Commands;

use App\Console;
use Ssaezba\AppSupport\Console\Flag;
use Ssaezba\AppSupport\Console\OptionList;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\AppSupport\Support\Facades\Cache;
use Ssaezba\AppSupport\Support\Facades\Log;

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