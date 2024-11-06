<?php

namespace App\Commands;

use ItiCps\Idmt\Output\CodeGenerator;
use ItiCps\Idmt\Providers\ModelSpec;
use ItiCps\Idmt\Support\Facades\Model;
use Exception;
use ItiCps\Code\Core\Directory;
use ItiCps\Code\Facades\Code;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Console\OutputDirectory;
use ItiCps\Console\Terminal;
use ItiCps\Support\Facades\Cache;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;

class GenerateCommand extends BaseCommand
{
    private string $lang;
    private ?Directory $root = null;

    public function getLang(): string
    {
        return $this->lang;
    }

    public function setLang(string $lang): void
    {
        $this->lang = $lang;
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
        $codeGeneratorClassName = Config::load("languages")[$lang];

        /** @var CodeGenerator $codeGenerator */
        $codeGenerator = new $codeGeneratorClassName($root);
        app()->instance("{$lang}-generator", $codeGenerator);

        foreach ($this->getActualArguments() as $inputFile) {

            $baseName = basename($inputFile);

            if (Cache::isset($baseName)) {
                Terminal::println("\nUsing the cached Stereotypes spec for '{$baseName}'", Terminal::Blue);
                /** @var ModelSpec $model */
                $model = Cache::get($baseName);
                Model::swap($model);
                Log::info("Package '{$model->getSpec()->getPackage()->getPackagePath()}' has been loaded from cache");
            } else {
                $model = $this->parseInputFile($inputFile, true);
                if (is_null($model)) {
                    Log::critical("Parse of file '$inputFile' has failed!");
                }
                Cache::set($baseName, $model);
            }

            $codeGenerator->run($this->config);
        }
    }

}