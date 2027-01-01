<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\App\Commands;

use Ssaezba\DataModel\App\Console;
use Composer\InstalledVersions;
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
    /**
     * Directory, at the root of a Composer package, with the CDML models it publishes
     */
    public const PackageModelDirectory = "cdml";

    public function boot(): void
    {
        // Options
        $inputDir = new InputDirectory("include", "I", false);
        $inputDir->setMultiple(true);
        $this->getOptionList()->addOption($inputDir);

        // Input argument
        $this->setUsage($this->getUsage() . " <input-file.cdml> [<input-file.cdml> ...]");
        $argument = new InputFile("input-file", "Input file(s) in CDML", true, true);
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

        /* Parse CDML file */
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

        // Add the CDML models published by the installed packages to the include path
        foreach ($this->getPackageModelDirectories() as $directory) {
            Log::debug("Adding package model directory '{$directory}'");
            set_include_path(get_include_path() . PATH_SEPARATOR . $directory);
        }
        if (!empty($this->config->get("include"))) {
            foreach ($this->config->get("include") as $directory) {
                Log::info("Adding include directory '{$directory}'");
                set_include_path(get_include_path() . PATH_SEPARATOR . $directory);
            }
        }

        Config::load("cdml");
    }

    /**
     * Directories with the CDML models published by the installed Composer packages.
     * A package publishes its models in a `cdml/` directory at its root
     * (e.g. ssaezba/datamodel-core publishes `core-types.cdml`).
     *
     * @return string[]
     */
    protected function getPackageModelDirectories(): array
    {
        $directories = [];
        foreach (InstalledVersions::getInstalledPackages() as $package) {
            $path = InstalledVersions::getInstallPath($package);
            if (!is_null($path) && is_dir($path . "/" . self::PackageModelDirectory)) {
                $directories[] = realpath($path . "/" . self::PackageModelDirectory);
            }
        }

        return array_unique($directories);
    }
}
