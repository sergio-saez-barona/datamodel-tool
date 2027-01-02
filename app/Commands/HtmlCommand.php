<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\App\Commands;

use Ssaezba\AppSupport\Console\Flag;
use Ssaezba\AppSupport\Console\OutputDirectory;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\AppSupport\Console\Value;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\DataModel\Output\Html\HtmlSite;

/**
 * Writes the CDML files as HTML pages identical to the source, with syntax highlighting and links to the
 * declaration of every type
 */
class HtmlCommand extends BaseCommand
{
    public function __construct()
    {
        parent::__construct();
        $this->setName("html");
        $this->setDescription("Writes the CDML files as HTML pages with syntax highlighting and links to the types");
        $this->setUsage("html -o <directory>");
    }

    public function boot(): void
    {
        parent::boot();
        $outputDir = new OutputDirectory("outputdir", "o", false);
        $outputDir->setRequired(true);
        $this->getOptionList()->addOption($outputDir);
        $lineNumbers = new Flag("line-numbers", "n");
        $lineNumbers->setDescription("Number the lines of the pages");
        $this->getOptionList()->addOption($lineNumbers);
        $styleSheet = new Value("stylesheet", "s", false);
        $styleSheet->setLabel("file");
        $styleSheet->setDescription("CSS file to write as " . HtmlSite::StyleSheet . " instead of the default one");
        $this->getOptionList()->addOption($styleSheet);
    }

    public function execute(): void
    {
        parent::execute();
        $styleSheet = $this->config->get("stylesheet");
        try {
            $site = new HtmlSite((array)Config::get("cdml.imports", []),
                (bool)$this->config->get("line-numbers", false), empty($styleSheet) ? null : (string)$styleSheet);
        } catch (\InvalidArgumentException $e) {
            Log::critical($e->getMessage());
        }
        foreach ($this->getActualArguments() as $inputFile) {
            try {
                $site->addFile($inputFile);
            } catch (\Exception $e) {
                Log::critical($e->getMessage());
            }
        }
        $directory = (string)$this->config->get("outputdir");
        try {
            $site->write($directory);
        } catch (\Exception $e) {
            Log::critical($e->getMessage());
        }
        Terminal::println("\n" . count($site->getPages()) . " pages written to '{$directory}'.", Terminal::Green);
    }
}
