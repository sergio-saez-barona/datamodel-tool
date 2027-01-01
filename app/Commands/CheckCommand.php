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
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\AppSupport\Support\Facades\Cache;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\DataModel\Code\ReservedWords;
use Ssaezba\DataModel\Model\ESpecificationSet;
use Ssaezba\DataModelCore\JSONSerializer;

class CheckCommand extends BaseCommand
{
    /**
     * CheckCommand constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->setName("check");
        $this->setDescription("Checks that the input file is a correct CDML specification");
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

        $this->loadOptions(Config::get("console.check.defs"));
        $this->loadFlags(Config::get("console.check.flags"));
    }

    /**
     * @inheritDoc
     */
    public function execute(): void
    {
        parent::execute();

        if (!empty($languages = (string)$this->config->get("lang", ""))) {
            try {
                ReservedWords::setActive(array_map('trim', explode(',', $languages)));
            } catch (\InvalidArgumentException $e) {
                Log::critical($e->getMessage());
            }
        }

        if ($this->config->get("json", false)) {
            // Loading the JSON writers and factories registers them
            app()->resolve("json.model.writer");
            app()->resolve("json.model.factory");
            app()->resolve("json.parser.writer");
            app()->resolve("json.parser.factory");
        }

        foreach ($this->getActualArguments() as $inputFile) {

            $baseName = basename($inputFile);

            if (Cache::isset($baseName)) {
                Terminal::println("\nCDML specification from '{$baseName}' has already been checked", Terminal::Blue);
            } else {
                $specification = $this->parseInputFile($inputFile, true);

                if (is_null($specification)) {
                    Log::critical("Parse of file '$inputFile' has failed!");
                }

                if ($this->config->get("json", false)) {
                    // The specification with the ones it imports: a self-contained object
                    $content = JSONSerializer::getInstance()->write(
                        ESpecificationSet::createSet($specification), $this->config->get("normalize-ids", false));
                    $jsonFile = $inputFile . ".json";
                    Log::info("Writing JSON to '{$jsonFile}'");
                    file_put_contents($jsonFile, $content);
                }

                unset($specification);
            }
        }
    }
}