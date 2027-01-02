<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\App\Commands;

use Ssaezba\AppSupport\Console\OutputDirectory;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\DataModel\Output\Cdml\CdmlWriter;
use Ssaezba\PhpFastCode\Facades\Code;
use Ssaezba\PhpFastCode\Facades\CodeFactory;

/**
 * Writes the CDML files in the canonical layout of the tool. The files are parsed, so this also checks them:
 * a file with errors is not written.
 */
class CdmlCommand extends BaseCommand
{
    public function __construct()
    {
        parent::__construct();
        $this->setName("cdml");
        $this->setDescription("Checks the CDML files and writes them again, formatted, with their documentation comments");
        $this->setUsage("cdml -o <directory>");
    }

    public function boot(): void
    {
        parent::boot();
        $outputDir = new OutputDirectory("outputdir", "o", false);
        $outputDir->setRequired(true);
        $this->getOptionList()->addOption($outputDir);
    }

    public function execute(): void
    {
        parent::execute();
        Code::setCurrentLanguage("cdml");
        $directory = (string)$this->config->get("outputdir");
        $root = CodeFactory::create("directory", $directory);
        $writer = new CdmlWriter((array)Config::get("cdml.imports", []), (array)Config::get("cdml.extensions", []));
        $names = [];
        foreach ($this->getActualArguments() as $inputFile) {
            $specification = $this->parseInputFile($inputFile, true);
            if (is_null($specification)) {
                Log::critical("Parse of file '$inputFile' has failed!");
            }
            $name = pathinfo($inputFile, PATHINFO_FILENAME);
            if (in_array($name, $names, true)) {
                Log::critical("Two input files would be written as '{$name}.cdml'");
            }
            $names[] = $name;
            $writer->write($specification, $root->addFile($name));
        }
        Terminal::println("\nWriting CDML to '{$directory}' ...", Terminal::Blue);
        $root->dump();
    }
}
