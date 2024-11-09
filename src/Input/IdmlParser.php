<?php

namespace ItiCps\Idmt\Input;

use ItiCps\Console\Terminal;
use ItiCps\Idmt\Contracts\ModelInterface;
use ItiCps\Idmt\Facades\Model;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Idmt\Model\ESpecification;
use ItiCps\Idmt\Model\ETypeReference;
use ItiCps\Idmt\Model\ExtensionSpec;
use ItiCps\Idmt\Model\ImportSpec;
use ItiCps\Idmt\Providers\ModelSpec;
use ItiCps\Idmt\Traits\ModelReferencesTrait;
use ItiCps\Input\Parser\ContextTrait;
use ItiCps\Input\Parser\ModelCheckTrait;
use ItiCps\Input\Parser\ParserNode;
use ItiCps\Input\Parser\ScannerBase;
use ItiCps\Input\Parser\TokenBase;
use ItiCps\Support\Facades\Cache;
use ItiCps\Support\Facades\Config;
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
        "filename", "stream", "model",
        "eSpecification", "fileImports", "ruleStack"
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

    public function getModel(): ?ModelSpec
    {
        return $this->model;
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

    protected function beginRuleIdmlSpec(ESpecification $specification): void
    {
        // Register model spec to be used by Model facade
        $this->model = new ModelSpec($specification);
        app()->instance(ModelInterface::class, $this->model);
        Model::swap($this->model);

        if (!in_array($specification->getTokenFilename(), Config::get("idml.imports"))) {
            // Import standard packages
            foreach (Config::get("idml.imports") as $alias => $filename) {
                $import = ImportSpec::create();
                $import->setAlias($alias);
                $import->setFilename($filename);
                $import->setTokenFilename($specification->getTokenFilename());
                $import->setTokenLine(0);
                $specification->addToImports($import);

                // Load standard file
                $this->checkImportSpec($import);
                // Import standard types into the current specification scope
                $specification->importTypesFrom($specification, $alias);
            }

            // Add standard extensions
            foreach (Config::get("idml.extensions") as $name => $url) {
                $extension = ExtensionSpec::create();
                $extension->setName($name);
                $extension->setUrl($url);
                $extension->setTokenFilename($specification->getTokenFilename());
                $extension->setTokenLine(0);
                $specification->addToExtensions($extension);
            }
        }
    }

    protected function beginRulePackageDef(EPackage $package): void
    {
        // Just to be usable during the parsing process
        $this->getESpecification()->setPackage($package);

        $import = $this->getESpecification()->findInImports($package->getName());
        $this->checkEntity("package", $package, $package->getName(), $import, "imported file");
    }

    protected function endRuleClassTypeDef(EClassType $classType): void
    {
        $importedType = $this->getESpecification()->findInImportedTypes($classType->getName());
        $this->checkEntity("class", $classType, $classType->getName(), $importedType, "imported type");

        if (is_null($classType->getSuperType()) && !$classType->isTransient()) {
            // Non transient class always extend EClass type
            $typeReference = ETypeReference::create();
            $typeReference->setName("EClass");
            $typeReference->setPackageAlias("ECore");
            $classType->setSuperType($typeReference);

            $this->getESpecification()->addToUsedTypes($typeReference);
        }
    }

    /****************************************************************************
     * TYPES
     ****************************************************************************/

    protected function checkImportSpec(ImportSpec $importSpec): void
    {
        $filename = $importSpec->getFilename();
        $packageName = $importSpec->getAlias();

        if (!isset($this->imports[$filename])) {
            // This file has not been imported jet ...
            // ... but it can be already loaded from another file
            if (Cache::isset($filename)) {
                // Retrieve the model
                /** @var ModelSpec $model */
                $model = Cache::get($filename);
                $specification = $model->getSpec();

                Log::info($importSpec->getLocationString(false) .
                    ": Loading '{$filename}' as '{$packageName}' from model cache!");
            } else {
                Log::info($importSpec->getLocationString(false) .
                    ": Loading '{$filename}' as '{$packageName}' ...");
                Log::incTab(LogLevel::INFO);

                // Save context
                $this->saveSet(...$this->specContext);

                // Parse new file
                $this->parseFile($filename);
                $specification = $this->getESpecification();

                // Store the model
                Cache::set($filename, $this->model);

                // Restore context
                $this->restoreSet(...$this->specContext);
                Model::swap($this->model);

                Log::decTab(LogLevel::INFO);
//                Log::info($importSpec->getLocationString(false) .
//                    ":  ... File '{$filename}' has been successfully loaded!");
            }

            // Mark as imported and store the ESpecification
            $this->imports[$filename] = $specification;
            $package = $specification->getPackage();

        } elseif (isset($this->fileImports[$filename])) {
            $this->semanticError($importSpec,
                "File '{$filename}' has already been included as '{$this->fileImports[$filename]}'");
        } elseif (is_null($this->imports[$filename])) {
            $this->semanticError($importSpec,
                "File '{$filename}' has been included recursively.");
        } else {
            Log::info($importSpec->getLocationString(false) .
                ": Loading '{$filename}' as '{$packageName}' from a previously imported package!");

            // Retrieve the package from the previously included file
            $package = $this->imports[$filename]->getPackage();
        }

        // Add the included package as loaded indexed by the alias
        $this->getESpecification()->addToLoadedPackages($package, $packageName);
        $this->fileImports[$filename] = $packageName;
    }

    protected function checkETypeReference(ETypeReference $typeReference): void
    {
        $specification = $this->getESpecification();

        // Check if the proper import exists
        $packageAlias = $typeReference->getPackageAlias();
        if (empty($packageAlias)) {
            $importedType = $specification->findInImportedTypes($typeReference->getName());
            if (!is_null($importedType)) {
                $typeReference->setPackageAlias($importedType->getPackage()->getName());
                $typeReference->setClassifier($importedType);
                // This reference is already resolved by an imported type
                return;
            }

            // If it is not an imported type, then it should be defined in the current package
            $typeReference->setPackageAlias($specification->getPackage()->getName());
        } elseif (is_null($specification->findInImports($packageAlias))) {
            $this->semanticError($typeReference,
                "Package '{$packageAlias}' has not been imported!");
        }

        // This type reference has to be resolved when the package is fully loaded
        // Log::info("Type reference '{$typeReference->getFullName()}' added");
        $specification->addToUsedTypes($typeReference);
    }

    protected function checkESpecification(ESpecification $specification): void
    {
        // Resolve type references
        $i_count = 0;
        foreach ($specification->getUsedTypes() as $typeReference) {
            $packageAlias = $typeReference->getPackageAlias();
            if ($specification->getPackage()->getName() === $packageAlias) {
                $package = $specification->getPackage();
            } else {
                $package = $specification->findInLoadedPackages($packageAlias);
            }

            $classifier = $package->findInTypes($typeReference->getName());
            if (is_null($classifier)) {
                $this->semanticError($typeReference,
                    "Type '{$typeReference->getName()}' not found in '$packageAlias'");
            }

            $i_count++;
            // Log::info("{$i_count}: Type reference '{$typeReference->getFullName()}' -> '{$classifier->getFullName()}'");
            $typeReference->setClassifier($classifier);
        }

        $specification->getPackage()->semanticCheck();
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

    public static function error(ParserNode $obj, string $message, bool $stop = true): void
    {
        $location = $obj->getLocationString(true, Terminal::Red);
        Log::error("{$location}: Semantic error. $message.");
        if ($stop) {
            die("\nParsing of '{$obj->getTokenFilename()}' stopped.\n");
        }
    }

}