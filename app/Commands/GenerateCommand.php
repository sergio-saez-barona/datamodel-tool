<?php

namespace App\Commands;

use Exception;
use ItiCps\Code\Core\Directory;
use ItiCps\Code\Facades\Code;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Console\OutputDirectory;
use ItiCps\Console\Terminal;
use ItiCps\Idmt\Facades\Model;
use ItiCps\Idmt\Model\ESpecification;
use ItiCps\Support\Facades\Cache;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;

class GenerateCommand extends BaseCommand
{
    private string $lang;
    private ?Directory $root = null;
    private ?string $rootDirectory = null;

    public function getLang(): string
    {
        return $this->lang;
    }

    public function setLang(string $lang): void
    {
        $this->lang = $lang;
    }

    public function setRootDirectory(?string $rootDirectory): void
    {
        $this->rootDirectory = $rootDirectory;
    }

    public function boot(): void
    {
        parent::boot();

        // Options
        $outputDir = new OutputDirectory("outputdir", "o", false);
        $outputDir->setRequired(true);
        $this->getOptionList()->addOption($outputDir);

        $this->loadOptions(Config::get("console.defs"));
    }

    public function dumpOutput(): void
    {
        Terminal::println("\nWriting '{$this->getLang()}' code ...", Terminal::Blue);

        // Writes down the actual files and directories
        $this->root->dump();
    }

    /**
     * @throws Exception
     */
    public function execute(): void
    {
        parent::execute();

        Code::setCurrentLanguage("core");

        $lang = $this->getLang();
        Log::info("Selected language: {$lang}");

        /** @var Directory $root */
        if (is_null($this->root)) {
            $this->root = CodeFactory::create("directory", $this->config->get("outputdir"));
        }
        $root = $this->root;

        // Actual Code class
        $rootDirectory = (!empty($this->rootDirectory)) ? $this->rootDirectory : $lang;
        $codeGenerator = app()->resolve("lang.{$lang}");
        $codeGenerator->initOutputDirectory($root, $rootDirectory);

        $modelFactory = app("parser")->getModelFactory();
        app()->resolve("factory.{$lang}")->updateFactory($modelFactory);

        foreach ($this->getActualArguments() as $inputFile) {
            $baseName = basename($inputFile);

            if (Cache::isset($baseName)) {
                Terminal::println("\nUsing the cached IDML spec for '{$baseName}'", Terminal::Blue);
                /** @var ESpecification $specification */
                $specification = Cache::get($baseName);
                Model::setSpec($specification);

                Log::info("Package '{$specification->getPackage()->getName()}' has been loaded from cache");
            } else {
                $specification = $this->parseInputFile($inputFile, true);
                if (is_null($specification)) {
                    Log::critical("Parse of file '$inputFile' has failed!");
                }
                Cache::set($baseName, $specification);
            }

            $codeGenerator->run($this->config);
        }
    }

}