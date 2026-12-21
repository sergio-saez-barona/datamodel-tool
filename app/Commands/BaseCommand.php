<?php

namespace App\Commands;

use App\Console;
use Ssaezba\AppSupport\Console\Command;
use Ssaezba\AppSupport\Console\InputDirectory;
use Ssaezba\AppSupport\Console\InputFile;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\DataModel\Contracts\ParserInterface;
use Ssaezba\DataModel\Facades\Model;
use Ssaezba\DataModel\Model\ESpecification;
use Ssaezba\DataModel\Providers\ModelSpec;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;

abstract class BaseCommand extends Command
{
    public function boot(): void
    {
        // Options
        $inputDir = new InputDirectory("include", "I", false);
        $inputDir->setMultiple(true);
        $this->getOptionList()->addOption($inputDir);

        // Input argument
        $this->setUsage($this->getUsage() . " <input-file.idml> [<input-file.idml> ...]");
        $argument = new InputFile("input-file", "Input file(s) in IDML", true, true);
        $this->addArgument($argument);
    }

    /**
     * @param $filename
     * @param bool $exitOnError
     * @return ModelSpec|null
     */
    protected function parseInputFile($filename, bool $exitOnError = true): ?ESpecification
    {
        Terminal::println("\nParsing data model from '{$filename}' ...", Terminal::Blue);

        /* Parse IDML file */
        /** @var ParserInterface $parser */
        $parser = app()->resolve("parser");
        $specification = null;
        try {
            $parser->parseFile($filename, $this->config->get("debug", false));
            $specification = Model::getSpec();

            Terminal::println("File '$filename' successfully parsed.", Terminal::Green);
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            Terminal::println("File '$filename' parsing has failed.", Terminal::Red);

            if ($exitOnError) {
                Terminal::println("");
                Log::critical("Unrecoverable errors encountered while parsing file '$filename'");
            } else {
                $specification = null;
            }
        }
        Terminal::println("");

        return $specification;
    }

    public function execute(): void
    {
        /** @var Console $console */
        $console = app();
        $console->showInfo();

        // Add data folder to the include path
        set_include_path(get_include_path() . PATH_SEPARATOR . $console->getBasePath() . "/data");
        if (!empty($this->config->get("include"))) {
            foreach ($this->config->get("include") as $directory) {
                Log::info("Adding include directory '{$directory}'");
                set_include_path(get_include_path() . PATH_SEPARATOR . $directory);
            }
        }

        Config::load("idml");
    }
}
