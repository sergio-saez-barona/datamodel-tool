<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\App\Commands;

use Exception;
use Ssaezba\PhpFastCode\Core\Directory;
use Ssaezba\PhpFastCode\Facades\Code;
use Ssaezba\PhpFastCode\Facades\CodeFactory;
use Ssaezba\AppSupport\Console\OutputDirectory;
use Ssaezba\PhpFastCode\Core\CodeHeader;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\DataModel\Facades\Model;
use Ssaezba\DataModel\Code\ReservedWords;
use Ssaezba\DataModel\Model\ESpecification;
use Ssaezba\AppSupport\Support\Facades\Cache;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;

class GenerateCommand extends BaseCommand
{
    /** Name of the tool in the signature of the generated files */
    public const Tool = "cdt-datamodel-tool";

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

        // Serialization format option
        $serialize = new \Ssaezba\AppSupport\Console\Value("serialize", "s", false);
        $serialize->setLabel("format");
        $serialize->setDescription("Generate serialization code for the specified format (json; rdf for PHP only) instead of model code");
        $this->getOptionList()->addOption($serialize);

        // composer.json with the data of the header of the generated files
        $composer = new \Ssaezba\AppSupport\Console\Value("composer");
        $composer->setLabel("file");
        $composer->setDescription("composer.json with the name, authors and license for the header of the generated " .
            "files (default: the one of the current directory or of its parents)");
        $this->getOptionList()->addOption($composer);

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
        // The names that are reserved words of the language cannot be generated
        ReservedWords::setActive([$lang]);

        $serializeFormat = $this->config->get("serialize", "");
        $this->setCodeHeader();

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

        // Select the appropriate CodeFactory based on --serialize option
        if (!empty($serializeFormat)) {
            $serializerKey = "serializer.{$lang}.{$serializeFormat}";
            Log::info("Serialization format: {$serializeFormat} (factory: {$serializerKey})");

            try {
                app()->resolve($serializerKey)->updateFactory($modelFactory);
            } catch (Exception $e) {
                Log::critical("No serializer registered for '{$serializerKey}'. Check config/app.php classes section.");
            }
        } else {
            app()->resolve("factory.{$lang}")->updateFactory($modelFactory);
        }

        foreach ($this->getActualArguments() as $inputFile) {
            $baseName = basename($inputFile);

            if (Cache::isset($baseName)) {
                Terminal::println("\nUsing the cached CDML spec for '{$baseName}'", Terminal::Blue);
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


    /**
     * Header of the generated files, from the composer.json of the project (anonymous if there is none or it
     * is incomplete, with a warning)
     */
    private function setCodeHeader(): void
    {
        try {
            $warning = CodeHeader::configure(self::Tool, $this->config->get("composer", ""));
        } catch (\InvalidArgumentException $error) {
            Log::critical(ucfirst($error->getMessage()));
        }
        if (!empty($warning)) {
            Log::warning($warning);
        }
    }
}
