<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Input;

use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\DataModel\Facades\Model;
use Ssaezba\DataModel\Model\ArrayCardinality;
use Ssaezba\DataModel\Model\EAnnotation;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EAttributeInit;
use Ssaezba\DataModel\Model\EAttributeListValue;
use Ssaezba\DataModel\Model\EAttributeValue;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EDetail;
use Ssaezba\DataModel\Model\EElementReference;
use Ssaezba\DataModel\Model\EEnumLiteral;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\ELiteralValue;
use Ssaezba\DataModel\Model\EModelElement;
use Ssaezba\DataModel\Model\ENamedElement;
use Ssaezba\DataModel\Model\ENativeRepresentation;
use Ssaezba\DataModel\Model\EObjectValue;
use Ssaezba\DataModel\Model\EOperation;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\EParameter;
use Ssaezba\DataModel\Model\EParameterValue;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ERecordValue;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\EReferenceInit;
use Ssaezba\DataModel\Model\EReferenceListValue;
use Ssaezba\DataModel\Model\EReferenceValue;
use Ssaezba\DataModel\Model\ESpecification;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\ETypedElement;
use Ssaezba\DataModel\Model\ETypeExpressionValue;
use Ssaezba\DataModel\Model\ETypeReference;
use Ssaezba\DataModel\Model\ExtensionSpec;
use Ssaezba\DataModel\Model\ImportSpec;
use Ssaezba\DataModel\Model\LiteralKind;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\DataModel\Traits\ModelReferencesTrait;
use Ssaezba\ParserSupport\ContextTrait;
use Ssaezba\ParserSupport\ModelCheckTrait;
use Ssaezba\ParserSupport\ParserNode;
use Ssaezba\ParserSupport\ScannerBase;
use Ssaezba\ParserSupport\TokenBase;
use Ssaezba\AppSupport\Support\Facades\Cache;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
use Psr\Log\LogLevel;

class CdmlParser extends Parser
{
    use ContextTrait;
    use ModelCheckTrait;
    use ModelReferencesTrait;

    /** @var ?ESpecification[] $imports */
    protected array $imports = [];
    /** @var string[] $fileImports */
    protected array $fileImports = [];

    private string $lastDocString = "";

    /**
     * @var array<string, string> Documentation comments, by the file, line and column of the token that follows
     *      them, waiting for the element that starts in that token
     */
    private array $pendingDocumentation = [];

    /** @var array<string, ENamedElement> The first element that starts in each token, by file, line and column */
    private array $startingElements = [];

    /**
     * @var string[] $specContext Indicates the attributes that have to save/restore when loading external includes
     */
    private array $specContext = [
        "filename", "stream", "fileImports", "ruleStack",
        "eSpecification"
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
            $this->setScanner(new CdmlScanner());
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
            $this->rememberDocumentation($this->lastDocString);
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
            $this->rememberDocumentation($this->lastDocString);
        }
    }

    /**
     * Gives a documentation comment to the element that starts in the next token. The comment is consumed together
     * with that token, so the element usually exists already; if not, the text waits for it.
     */
    private function rememberDocumentation(string $text): void
    {
        $key = $this->documentationKey($this->getStream()->current());
        if (isset($this->startingElements[$key])) {
            $this->startingElements[$key]->setDocumentation($text);
        } else {
            $this->pendingDocumentation[$key] = $text;
        }
    }

    private function documentationKey(TokenBase $token): string
    {
        return "{$this->getStream()->getFilename()}:{$token->line}:{$token->column}";
    }

    /**
     * The first element of the model that starts in a token takes the documentation comment that precedes it
     */
    protected function setLocation(ParserNode $obj): void
    {
        parent::setLocation($obj);
        if ($obj instanceof ENamedElement) {
            $key = $this->documentationKey($this->getStream()->current());
            if (isset($this->startingElements[$key])) {
                return;
            }
            $this->startingElements[$key] = $obj;
            if (isset($this->pendingDocumentation[$key])) {
                $obj->setDocumentation($this->pendingDocumentation[$key]);
                unset($this->pendingDocumentation[$key]);
            }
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

    protected function beginRuleCdmlSpec(ESpecification $specification): void
    {
        // Update the specification into Model facade
        Model::setSpec($specification);

        $basename = basename($specification->getTokenFilename());

        if (!in_array($basename, Config::get("cdml.imports"))) {
            echo "File: " . $specification->getTokenFilename() . "\n";
            // Import standard packages
            foreach (Config::get("cdml.imports") as $alias => $filename) {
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
            foreach (Config::get("cdml.extensions") as $name => $url) {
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

        if ($this->getCurrentPackage()->isTransient()) {
            $classType->setTransient(true);
        }

        if (is_null($classType->getSuperType()) && !$classType->isTransient()) {
            // Non transient class always extend EClass type
            $typeReference = ETypeReference::create();
            $typeReference->setName(Std::ENameClass);
            $typeReference->setPackageAlias(Std::CorePackage);
            $classType->setSuperType($typeReference);

            $this->getESpecification()->addToUsedTypes($typeReference);
        }
    }

    protected function endRuleAttributeDef(EAttribute $attribute): void
    {
        if ($this->getCurrentPackage()->isTransient()) {
            $attribute->setTransient(true);
        }

        if ($attribute->isDerived()) {
            $attribute->setTransient(true);
        }
    }

    protected function endRuleReferenceDef(EReference $reference): void
    {
        if ($this->getCurrentPackage()->isTransient()) {
            $reference->setTransient(true);
        }

        if ($reference->isDerived()) {
            $reference->setTransient(true);
        }
    }

    protected function endRuleIdentifierLiteralValue(ELiteralValue $literalValue): void
    {
        if (in_array(strtolower($literalValue->getValue()) , ["true", "false"])) {
            $literalValue->setLiteralKind(LiteralKind::Boolean);
        } else {
            $literalValue->setLiteralKind(LiteralKind::Enumerate);
        }
    }

    protected function endRuleIntegerLiteralValue(ELiteralValue $literalValue): void
    {
        $literalValue->setLiteralKind(LiteralKind::Integer);
    }

    protected function endRuleDecimalLiteralValue(ELiteralValue $literalValue): void
    {
        $literalValue->setLiteralKind(LiteralKind::Decimal);
    }

    protected function endRuleStringLiteralValue(ELiteralValue $literalValue): void
    {
        $literalValue->setLiteralKind(LiteralKind::String);
    }

    /****************************************************************************
     * TYPES
     ****************************************************************************/

    protected function checkESpecification(ESpecification $specification): void
    {
        // Resolve type references
        // $i_count = 0;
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

            // $i_count++;
            // Log::info("{$i_count}: Type reference '{$typeReference->getFullName()}' -> '{$classifier->getFullName()}'");
            $typeReference->setClassifier($classifier);
        }

        $specification->getPackage()->semanticCheck();
    }

    protected function checkImportSpec(ImportSpec $importSpec): void
    {
        $filename = $importSpec->getFilename();
        $packageName = $importSpec->getAlias();

        if (!isset($this->imports[$filename])) {
            // This file has not been imported jet ...
            // ... but it can be already loaded from another file
            if (Cache::isset($filename)) {
                // Retrieve the model
                $specification = Cache::get($filename);

                Log::info($importSpec->getLocationString(false, Terminal::Blue) .
                    ": Loading '{$filename}' as '{$packageName}' from cache!");
            } else {
                Log::info($importSpec->getLocationString(false, Terminal::Blue) .
                    ": Loading '{$filename}' as '{$packageName}' ...");
                Log::incTab(LogLevel::INFO);

                // Save context
                $this->saveSet(...$this->specContext);

                // Parse new file
                $this->parseFile($filename);
                $specification = $this->getESpecification();

                // Store the model
                Cache::set($filename, $specification);

                // Restore context
                $this->restoreSet(...$this->specContext);
                Model::setSpec($this->getESpecification());

                Log::decTab(LogLevel::INFO);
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
            Log::info($importSpec->getLocationString(false, Terminal::Blue) .
                ": Loading '{$filename}' as '{$packageName}' from a previously imported package!");

            // Retrieve the package from the previously included file
            $package = $this->imports[$filename]->getPackage();
        }

        // Add the included package as loaded indexed by the alias
        $this->getESpecification()->addToLoadedPackages($package, $packageName);
        $this->fileImports[$filename] = $packageName;
    }

    protected function checkExtensionSpec(ExtensionSpec $extensionSpec): void
    {

    }

    protected function checkEPackage(EPackage $ePackage): void
    {

    }

    protected function checkEClassType(EClassType $eClassType): void
    {

    }

    protected function checkEStructuralElement(EStructuralElement $eStructuralElement): void
    {

    }

    protected function checkEAttribute(EAttribute $eAttribute): void
    {
        if ($eAttribute->isDerived()) {
            $this->currentClassifier->setUserCode(true);
            if ($eAttribute->isAlias()) {
                $this->semanticError($eAttribute,
                    "Derived attribute '{$eAttribute->getName()}' cannot be an alias");
            }
        }
    }

    protected function checkEReference(EReference $eReference): void
    {
        if ($eReference->isDerived()) {
            $this->currentClassifier->setUserCode(true);
            if ($eReference->isRefinement()) {
                $this->semanticError($eReference,
                    "Derived reference '{$eReference->getName()}' cannot refine another reference");
            }
        }

        if ($eReference->getRelationKind() == ReferenceRelationship::Containment && $eReference->isRefinement()) {
            $this->semanticError($eReference,
                "Containment reference '{$eReference->getName()}' cannot refine another reference");
        }
    }

    protected function checkEOperation(EOperation $eOperation): void
    {
        if (!$eOperation->isAbstract()) {
            $this->currentClassifier->setUserCode(true);
        }
    }

    protected function checkEParameter(EParameter $eParameter): void
    {

    }

    protected function checkEInterfaceType(EInterfaceType $eInterfaceType): void
    {

    }

    protected function checkERecordType(ERecordType $eRecordType): void
    {

    }

    protected function checkEBasicType(EBasicType $eBasicType): void
    {

    }

    protected function checkENativeRepresentation(ENativeRepresentation $eNativeRepresentation): void
    {

    }

    protected function checkEEnumType(EEnumType $eEnumType): void
    {

    }

    protected function checkEEnumLiteral(EEnumLiteral $eEnumLiteral): void
    {
        if (empty($eEnumLiteral->getLabel())) {
            $eEnumLiteral->setLabel($eEnumLiteral->getName());
        }
    }

    protected function checkEAttributeInit(EAttributeInit $eAttributeInit): void
    {

    }

    protected function checkEAttributeValue(EAttributeValue $eAttributeValue): void
    {

    }

    protected function checkEReferenceInit(EReferenceInit $eReferenceInit): void
    {

    }

    protected function checkEReferenceValue(EReferenceValue $eReferenceValue): void
    {

    }

    protected function checkEParameterValue(EParameterValue $EParameterValue): void
    {

    }

    protected function checkELiteralValue(ELiteralValue $eLiteralValue): void
    {

    }

    protected function checkETypeExpressionValue(ETypeExpressionValue $eTypeExpressionValue): void
    {

    }

    protected function checkERecordValue(ERecordValue $eRecordValue): void
    {

    }

    protected function checkEAttributeListValue(EAttributeListValue $eAttributeListValue): void
    {

    }

    protected function checkEObjectValue(EObjectValue $eObjectValue): void
    {

    }

    protected function checkEReferenceListValue(EReferenceListValue $eReferenceListValue): void
    {

    }

    protected function checkEModelElement(EModelElement $eModelElement): void
    {

    }

    protected function checkEAnnotation(EAnnotation $eAnnotation): void
    {

    }

    protected function checkEDetail(EDetail $eDetail): void
    {

    }

    protected function checkSingleCardinality(SingleCardinality $singleCardinality): void
    {

    }

    protected function checkArrayCardinality(ArrayCardinality $arrayCardinality): void
    {

    }

    protected function checkMapCardinality(MapCardinality $mapCardinality): void
    {
        $usedIndex = $mapCardinality->getUsedIndex();

        if (!empty($usedIndex)) {
            /* Current member is only set in references and attributes */
            /* if (is_null($this->getCurrentAttribute()) && is_null($this->getCurrentReference())) {
                $this->semanticError($mapCardinality,
                    "Map index specification is not allowed outside attribute or reference definition");
            }
            */
        }
    }

    protected function checkETypedElement(ETypedElement $eTypedElement): void
    {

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

    protected function checkEElementReference(EElementReference $eElementReference): void
    {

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