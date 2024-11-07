<?php

namespace ItiCps\Idmt\Input;

use ItiCps\Idmt\Contracts\ModelInterface;
use ItiCps\Idmt\Facades\Model;
use ItiCps\Idmt\Model\ESpecification;
use ItiCps\Idmt\Model\ImportSpec;
use ItiCps\Idmt\Providers\ModelSpec;
use ItiCps\Idmt\Traits\ModelReferencesTrait;
use ItiCps\Input\Parser\ContextTrait;
use ItiCps\Input\Parser\ModelCheckTrait;
use ItiCps\Input\Parser\ParserNode;
use ItiCps\Input\Parser\ScannerBase;
use ItiCps\Input\Parser\TokenBase;
use ItiCps\Support\Facades\Cache;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

class IdmlParser extends Parser
{
    use ContextTrait;
    use ModelCheckTrait;
    use ModelReferencesTrait;

    private ?ModelSpec $model = null;

    /** @var ?ESpecification[] $imports */
    protected array $imports = [];
    /** @var string[] $fileImports */
    protected array $fileImports = [];

    private string $lastDocString = "";

    /**
     * @var string[] $specContext Indicates the attributes that have to save/restore when loading external includes
     */
    private array $specContext = [
        "filename", "stream", "model", "packageSpec",
        "imports", "fileImports", "ruleStack"
    ];


    protected function init(): void
    {
        // These arrays are file specific, so they have to be initialised
        $this->initRuleStack();
        $this->fileImports = [];

        // To avoid recursive inclusion
        $this->imports[$this->filename] = null;

        // Add handler for retrieving doc strings
        $this->getStream()->setTokenHandler(Token::LINE_COMMENT, [$this, "lineCommentHandler"]);
        $this->getStream()->setTokenHandler(Token::BLOCK_COMMENT, [$this, "blockCommentHandler"]);
        $this->getStream()->setIgnoreNotStored(true);
    }

    protected function getScanner(): ScannerBase
    {
        if (is_null($this->scanner)) {
            $this->setScanner(new IdmlScanner());
        }

        return $this->scanner;
    }

    /****************************************************************************
     * DOC STRING MANAGEMENT
     ****************************************************************************/

    public function lineCommentHandler(TokenBase $token): void
    {
        $this->lastDocString = "";
        if (str_starts_with($token->value, "*")) {
            // Doc comment
            $this->lastDocString = trim(substr($token->value, 1));
        }
    }

    public function blockCommentHandler(TokenBase $token): void
    {
        $this->lastDocString = "";
        if (str_starts_with($token->value, "*")) {
            // Doc comment
            $docString = substr($token->value, 1);
            $docString = preg_replace('/\h*\v\h*\*/', "\n", $docString);
            $this->lastDocString = trim($docString);
        }
    }

    public function getLastDocString(): string
    {
        // Reading the doc string consumes it
        $str = $this->lastDocString;
        $this->lastDocString = "";

        return $str;
    }

    /****************************************************************************
     * RULES
     ****************************************************************************/

    protected function beginRuleESpecification(ESpecification $specification): void
    {
        // Register model spec to be used by Model facade
        $this->model = new ModelSpec($specification);
        app()->instance(ModelInterface::class, $this->model);
        Model::swap($this->model);
    }

    /****************************************************************************
     * TYPES
     ****************************************************************************/

    protected function checkImportSpec(ImportSpec $importSpec): void
    {
        $filename = $importSpec->getFilename();
        $packageName = $importSpec->getAlias();

        if (!isset($this->includes[$filename])) {
            // This file has not been included jet ...
            // ... but it can be already loaded from another file
            if (Cache::isset($filename)) {
                // Retrieve the model
                /** @var ModelSpec $model */
                $model = Cache::get($filename);
                $extensionSpec = $model->getSpec();

                Log::info($importSpec->getLocationString(false) . ": Loading '{$filename}' as '{$packageName}' from model cache!");
            } else {
                Log::info($importSpec->getLocationString(false) . ": Loading '{$filename}' as '{$packageName}'...");
                Log::incTab(LogLevel::INFO);

                // Save context
                $this->saveSet(...$this->specContext);

                // Parse new file
                $this->parseFile($filename);
                $extensionSpec = $this->getESpecification();

                // Store the model
                Cache::set($filename, $this->model);

                // Restore context
                $this->restoreSet(...$this->specContext);
                Model::swap($this->model);

                Log::decTab(LogLevel::INFO);
                Log::info($importSpec->getLocationString(false) . ":  ... File '{$filename}' has been successfully loaded!");
            }

            // Mark as included and store the extensionSpec
            $this->includes[$filename] = $extensionSpec;
            $packageSpec = $extensionSpec->getPackage();

            // Add the included package as loaded indexed by the alias
            $this->getESpecification()->addToLoadedPackages($packageSpec, $packageName);
            $this->fileIncludes[$filename] = $packageName;

        } elseif (isset($this->fileIncludes[$filename])) {
            $this->semanticError($importSpec, "File '{$filename}' has already been included as '{$this->fileIncludes[$filename]}'");
        } elseif (!is_null($this->includes[$filename])) {
            Log::info($importSpec->getLocationString(false) . ": Loading '{$filename}' as '{$packageName}' from a previously included package!");

            // Retrieve the package from the previously included file
            $packageSpec = $this->includes[$filename]->getPackage();

            // Add the included package as loaded
            $this->getESpecification()->addToLoadedPackages($packageSpec);
            $this->fileIncludes[$filename] = $packageName;
        } else {
            $this->semanticError($importSpec, "File '{$filename}' has been included recursively.");
        }
    }

    /****************************************************************************
     * HELPER METHODS
     ****************************************************************************/

    /**
     * @param string $kind
     * @param ParserNode $source
     * @param string $sourceName
     * @param ParserNode|null $target
     * @param string $targetName
     * @return void
     */
    private function checkEntity(
        string      $kind,
        ParserNode  $source,
        string      $sourceName,
        ?ParserNode $target,
        string      $targetName): void
    {
        if (!is_null($target)) {
            $this->semanticError($source,
                ucfirst($kind) . " name '{$sourceName}' clashes with {$targetName} in '{$target->getLocationString(false)}'");
        }
    }


}