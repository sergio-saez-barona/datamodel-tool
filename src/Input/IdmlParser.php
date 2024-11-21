<?php

namespace ItiCps\Idmt\Input;

use ItiCps\Console\Terminal;
use ItiCps\Idmt\Facades\Model;
use ItiCps\Idmt\Model\ArrayCardinality;
use ItiCps\Idmt\Model\EAnnotation;
use ItiCps\Idmt\Model\EAttribute;
use ItiCps\Idmt\Model\EAttributeInit;
use ItiCps\Idmt\Model\EAttributeListValue;
use ItiCps\Idmt\Model\EAttributeValue;
use ItiCps\Idmt\Model\EBasicType;
use ItiCps\Idmt\Model\EClassifier;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EDataType;
use ItiCps\Idmt\Model\EDataTypeValue;
use ItiCps\Idmt\Model\EDetail;
use ItiCps\Idmt\Model\EElementReference;
use ItiCps\Idmt\Model\EEnumLiteral;
use ItiCps\Idmt\Model\EEnumType;
use ItiCps\Idmt\Model\EInterfaceType;
use ItiCps\Idmt\Model\ELiteralValue;
use ItiCps\Idmt\Model\EModelElement;
use ItiCps\Idmt\Model\ENativeRepresentation;
use ItiCps\Idmt\Model\EObjectValue;
use ItiCps\Idmt\Model\EOperation;
use ItiCps\Idmt\Model\EPackage;
use ItiCps\Idmt\Model\EParameter;
use ItiCps\Idmt\Model\EReference;
use ItiCps\Idmt\Model\EReferenceInit;
use ItiCps\Idmt\Model\EReferenceListValue;
use ItiCps\Idmt\Model\EReferenceValue;
use ItiCps\Idmt\Model\ESpecification;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Idmt\Model\ETypedElement;
use ItiCps\Idmt\Model\ETypeExpressionValue;
use ItiCps\Idmt\Model\ETypeReference;
use ItiCps\Idmt\Model\ExtensionSpec;
use ItiCps\Idmt\Model\ImportSpec;
use ItiCps\Idmt\Model\LiteralKind;
use ItiCps\Idmt\Model\MapCardinality;
use ItiCps\Idmt\Model\ReferenceRelationship;
use ItiCps\Idmt\Model\SingleCardinality;
use ItiCps\Idmt\Support\Std;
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

    /** @var ?ESpecification[] $imports */
    protected array $imports = [];
    /** @var string[] $fileImports */
    protected array $fileImports = [];

    private string $lastDocString = "";

    private ?EClassifier $currentClassifier;
    private ?EStructuralElement $currentMember;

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

    protected function beginRuleIdmlSpec(ESpecification $specification): void
    {
        // Update the specification into Model facade
        Model::setSpec($specification);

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

    protected function beginRuleClassTypeSpec(EClassType $classType): void
    {
        $this->currentClassifier = $classType;
    }

    protected function endRuleClassTypeDef(EClassType $classType): void
    {
        $importedType = $this->getESpecification()->findInImportedTypes($classType->getName());
        $this->checkEntity("class", $classType, $classType->getName(), $importedType, "imported type");

        if (is_null($classType->getSuperType()) && !$classType->isTransient()) {
            // Non transient class always extend EClass type
            $typeReference = ETypeReference::create();
            $typeReference->setName(Std::ENameClass);
            $typeReference->setPackageAlias(Std::CorePackage);
            $classType->setSuperType($typeReference);

            $this->getESpecification()->addToUsedTypes($typeReference);
        }
    }

    protected function beginRuleDataTypeSpec(EDataType $dataType): void
    {
        $this->currentClassifier = $dataType;
    }

    protected function beginRuleBasicTypeSpec(EBasicType $basicType): void
    {
        $this->currentClassifier = $basicType;
    }

    protected function beginRuleEnumTypeSpec(EEnumType $enumType): void
    {
        $this->currentClassifier = $enumType;
    }

    protected function beginRuleAttributeSpec(EAttribute $attribute): void
    {
        $this->currentMember = $attribute;
    }

    protected function endRuleAttributeSpec(EAttribute $attribute): void
    {
        $this->currentMember = null;
    }

    protected function beginRuleReferenceSpec(EReference $reference): void
    {
        $this->currentMember = $reference;
    }

    protected function endRuleReferenceSpec(EReference $reference): void
    {
        $this->currentMember = null;
    }

    protected function endRuleIdentifierLiteralValue(ELiteralValue $literalValue): void
    {
        if (in_array($literalValue->getValue() , ["true", "false"])) {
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
        $this->currentClassifier->setUserCode(true);
    }

    protected function checkEParameter(EParameter $eParameter): void
    {

    }

    protected function checkEInterfaceType(EInterfaceType $eInterfaceType): void
    {

    }

    protected function checkEDataType(EDataType $eDataType): void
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

    protected function checkELiteralValue(ELiteralValue $eLiteralValue): void
    {

    }

    protected function checkETypeExpressionValue(ETypeExpressionValue $eTypeExpressionValue): void
    {

    }

    protected function checkEDataTypeValue(EDataTypeValue $eDataTypeValue): void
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
            if (is_null($this->currentMember)) {
                $this->semanticError($mapCardinality,
                    "Map index specification is not allowed outside attribute or reference definition");
            }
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