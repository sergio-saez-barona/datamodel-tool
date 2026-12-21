<?php

/**
 * @file Parser.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Ssaezba\DataModel\Input;

use Ssaezba\DataModel\Model\ArrayCardinality;
use Ssaezba\DataModel\Model\DataKind;
use Ssaezba\DataModel\Model\EAnnotation;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EAttributeExpression;
use Ssaezba\DataModel\Model\EAttributeInit;
use Ssaezba\DataModel\Model\EAttributeInlineValue;
use Ssaezba\DataModel\Model\EAttributeListValue;
use Ssaezba\DataModel\Model\EAttributeValue;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EClassValue;
use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\EDetail;
use Ssaezba\DataModel\Model\EElementReference;
use Ssaezba\DataModel\Model\EEnumLiteral;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EInterfaceType;
use Ssaezba\DataModel\Model\ELiteralValue;
use Ssaezba\DataModel\Model\EModelElement;
use Ssaezba\DataModel\Model\ENativeRepresentation;
use Ssaezba\DataModel\Model\EObjectValue;
use Ssaezba\DataModel\Model\EOperation;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\EParameter;
use Ssaezba\DataModel\Model\EParameterValue;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\ERecordValue;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\EReferenceExpression;
use Ssaezba\DataModel\Model\EReferenceInit;
use Ssaezba\DataModel\Model\EReferenceListValue;
use Ssaezba\DataModel\Model\EReferenceValue;
use Ssaezba\DataModel\Model\ESpecification;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\ETypeExpressionValue;
use Ssaezba\DataModel\Model\ETypeReference;
use Ssaezba\DataModel\Model\ETypedElement;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ExtensionSpec;
use Ssaezba\DataModel\Model\ImportSpec;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\NativeKind;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\Permission;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\ReferenceResolution;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\Visibility;

abstract class Parser extends \Ssaezba\ParserSupport\ParserBase
{
    abstract protected function beginRule(string $rule, ?object $object, string $typeName, bool $isNew);
    abstract protected function endRule(string $rule, ?object $object, string $typeName, bool $isNew);

    /**** PARSER MEMBERS **********************/

    protected ?ESpecification $eSpecification = null;
    protected ?EPackage $currentPackage = null;
    protected ?EClassifier $currentClassifier = null;
    protected ?EAttribute $currentAttribute = null;
    protected ?EReference $currentReference = null;
    protected ?EOperation $currentOperation = null;
    private ?ModelFactory $factory =  null;

    /**** MAIN RULE ***************************/

    public function parseMainRule(): void
    {
        $stream = $this->getStream();

        $this->eSpecification = $this->parseIdmlSpec();

        $stream->expect(Token::EOF);
    }

    /**** ACCESS METHODS **********************/

    public function getESpecification(): ?ESpecification
    {
        return $this->eSpecification;
    }

    protected function setESpecification(?ESpecification $_eSpecification): void
    {
        $this->eSpecification = $_eSpecification;
    }

    public function getCurrentPackage(): ?EPackage
    {
        return $this->currentPackage;
    }

    protected function setCurrentPackage(?EPackage $_currentPackage): void
    {
        $this->currentPackage = $_currentPackage;
    }

    public function getCurrentClassifier(): ?EClassifier
    {
        return $this->currentClassifier;
    }

    protected function setCurrentClassifier(?EClassifier $_currentClassifier): void
    {
        $this->currentClassifier = $_currentClassifier;
    }

    public function getCurrentAttribute(): ?EAttribute
    {
        return $this->currentAttribute;
    }

    protected function setCurrentAttribute(?EAttribute $_currentAttribute): void
    {
        $this->currentAttribute = $_currentAttribute;
    }

    public function getCurrentReference(): ?EReference
    {
        return $this->currentReference;
    }

    protected function setCurrentReference(?EReference $_currentReference): void
    {
        $this->currentReference = $_currentReference;
    }

    public function getCurrentOperation(): ?EOperation
    {
        return $this->currentOperation;
    }

    protected function setCurrentOperation(?EOperation $_currentOperation): void
    {
        $this->currentOperation = $_currentOperation;
    }

    public function getModelFactory(): ModelFactory
    {
        if (is_null($this->factory)) {
            $this->factory = new ModelFactory();
        }
        return $this->factory;
    }

    private function createObject(string $key): object
    {
        return $this->getModelFactory()->createObject($key);
    }

    /**** PARSER RULES ************************/

    /*
     * @rule:
     * idml_spec ::=
     *     { import=import_spec | extension=extension_spec }* package=package_spec .
     */
    private function parseIdmlSpec(): ESpecification
    {
        $stream = $this->getStream();

        $_eSpecification = $this->createObject(ModelObject::ESpecification);
        $this->setESpecification($_eSpecification);

        $this->beginRule(Rules::IDML_SPEC, $_eSpecification, "ESpecification", true);

        while ($stream->test(Token::IDENT, [Keywords::K_IMPORT, Keywords::K_EXTENSION])) {
            if ($stream->test(Token::IDENT)) {
                switch ($stream->current()->value) {
                    case Keywords::K_IMPORT:
                        $_import = $this->parseImportSpec();
                        if (!is_null($_eSpecification->findInImports($_import->getAlias()))) {
                            $this->uniquenessError($_import, "imports", $_import->getAlias());
                        }
                        $_eSpecification->addToImports($_import);
                        break;
                    case Keywords::K_EXTENSION:
                        $_extension = $this->parseExtensionSpec();
                        if (!is_null($_eSpecification->findInExtensions($_extension->getName()))) {
                            $this->uniquenessError($_extension, "extensions", $_extension->getName());
                        }
                        $_eSpecification->addToExtensions($_extension);
                        break;
                    default:
                        $stream->unexpectedToken($stream->current(), "'import' | 'extension'");
                }
            } else {
                $stream->unexpectedToken($stream->current(), "'import' | 'extension'");
            }
        }

        $_package = $this->parsePackageSpec();
        $_eSpecification->setPackage($_package);

        $this->endRule(Rules::IDML_SPEC, $_eSpecification, "ESpecification", true);

        return $_eSpecification;
    }

    /*
     * @rule:
     * import_spec ::=
     *     "import" filename=STRING "as" alias=IDENT ';' .
     */
    private function parseImportSpec(): ImportSpec
    {
        $stream = $this->getStream();

        $_importSpec = $this->createObject(ModelObject::ImportSpec);
        $this->beginRule(Rules::IMPORT_SPEC, $_importSpec, "ImportSpec", true);

        $stream->expect(Token::IDENT, Keywords::K_IMPORT);

        $_filename = $stream->expect(Token::STRING)->value;
        $_importSpec->setFilename($_filename);

        $stream->expect(Token::IDENT, Keywords::K_AS);

        $_alias = $stream->expect(Token::IDENT)->value;
        $_importSpec->setAlias($_alias);

        $stream->expect(Token::SYMBOL, ';');

        $this->endRule(Rules::IMPORT_SPEC, $_importSpec, "ImportSpec", true);

        return $_importSpec;
    }

    /*
     * @rule:
     * extension_spec ::=
     *     "extension" url=STRING "as" name=IDENT ';' .
     */
    private function parseExtensionSpec(): ExtensionSpec
    {
        $stream = $this->getStream();

        $_extensionSpec = $this->createObject(ModelObject::ExtensionSpec);
        $this->beginRule(Rules::EXTENSION_SPEC, $_extensionSpec, "ExtensionSpec", true);

        $stream->expect(Token::IDENT, Keywords::K_EXTENSION);

        $_url = $stream->expect(Token::STRING)->value;
        $_extensionSpec->setUrl($_url);

        $stream->expect(Token::IDENT, Keywords::K_AS);

        $_name = $stream->expect(Token::IDENT)->value;
        $_extensionSpec->setName($_name);

        $stream->expect(Token::SYMBOL, ';');

        $this->endRule(Rules::EXTENSION_SPEC, $_extensionSpec, "ExtensionSpec", true);

        return $_extensionSpec;
    }

    /*
     * @rule:
     * package_spec ::=
     *     package_def '{' { package_element }+ '}' .
     */
    private function parsePackageSpec(): EPackage
    {
        $stream = $this->getStream();

        $_ePackage = $this->createObject(ModelObject::EPackage);
        $this->setCurrentPackage($_ePackage);

        $this->beginRule(Rules::PACKAGE_SPEC, $_ePackage, "EPackage", true);

        $this->parsePackageDef($_ePackage);

        $stream->expect(Token::SYMBOL, '{');

        do {
            $this->parsePackageElement($_ePackage);
        } while ($stream->test(Token::IDENT, [Keywords::K_CLASS, Keywords::K_INTERFACE, Keywords::K_RECORD, Keywords::K_TYPE, Keywords::K_ENUM]));

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::PACKAGE_SPEC, $_ePackage, "EPackage", true);
        $this->setCurrentPackage(null);

        return $_ePackage;
    }

    /*
     * @rule:
     * package_def ::=
     *     "package" package_ns name=IDENT [ package_flags ] .
     */
    private function parsePackageDef(EPackage $_ePackage): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::PACKAGE_DEF, $_ePackage, "EPackage", false);

        $stream->expect(Token::IDENT, Keywords::K_PACKAGE);

        $this->parsePackageNs($_ePackage);

        $_name = $stream->expect(Token::IDENT)->value;
        $_ePackage->setName($_name);

        if ($stream->test(Token::IDENT, Keywords::K_IS)) {
            $this->parsePackageFlags($_ePackage);
        }

        $this->endRule(Rules::PACKAGE_DEF, $_ePackage, "EPackage", false);
    }

    /*
     * @rule:
     * package_ns ::=
     *     { parent=IDENT '.' }* .
     */
    private function parsePackageNs(EPackage $_ePackage): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::PACKAGE_NS, $_ePackage, "EPackage", false);

        while ($stream->test(Token::IDENT) and $stream->test(Token::SYMBOL, '.', 1)) {
            $_parent = $stream->expect(Token::IDENT)->value;
            $_ePackage->addToParents($_parent);

            $stream->expect(Token::SYMBOL, '.');
        }

        $this->endRule(Rules::PACKAGE_NS, $_ePackage, "EPackage", false);
    }

    /*
     * @rule:
     * package_flags ::=
     *     "is" package_options .
     */
    private function parsePackageFlags(EPackage $_ePackage): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::PACKAGE_FLAGS, $_ePackage, "EPackage", false);

        $stream->expect(Token::IDENT, Keywords::K_IS);

        $this->parsePackageOptions($_ePackage);

        $this->endRule(Rules::PACKAGE_FLAGS, $_ePackage, "EPackage", false);
    }

    /*
     * @rule:
     * package_options ::=
     *     transient=is_transient .
     */
    private function parsePackageOptions(EPackage $_ePackage): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::PACKAGE_OPTIONS, $_ePackage, "EPackage", false);

        $_transient = $this->parseIsTransient();
        $_ePackage->setTransient($_transient);

        $this->endRule(Rules::PACKAGE_OPTIONS, $_ePackage, "EPackage", false);
    }

    /*
     * @rule:
     * package_element ::=
     *     type=package_type_element .
     */
    private function parsePackageElement(EPackage $_ePackage): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::PACKAGE_ELEMENT, $_ePackage, "EPackage", false);

        $_type = $this->parsePackageTypeElement();
        if (!is_null($_ePackage->findInTypes($_type->getName()))) {
            $this->uniquenessError($_type, "types", $_type->getName());
        }
        $_ePackage->addToTypes($_type);

        $this->endRule(Rules::PACKAGE_ELEMENT, $_ePackage, "EPackage", false);
    }

    /*
     * @rule:
     * package_type_element ::=
     *     e_classifier=class_type_spec
     *     | e_classifier=interface_spec
     *     | e_classifier=record_type_spec
     *     | e_classifier=basic_type_spec
     *     | e_classifier=enum_type_spec .
     */
    private function parsePackageTypeElement(): EClassifier
    {
        $stream = $this->getStream();

        $_eClassifier = null;
        $this->setCurrentClassifier($_eClassifier);

        $this->beginRule(Rules::PACKAGE_TYPE_ELEMENT, $_eClassifier, "EClassifier", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_CLASS:
                    $_eClassifier = $this->parseClassTypeSpec();
                    break;
                case Keywords::K_INTERFACE:
                    $_eClassifier = $this->parseInterfaceSpec();
                    break;
                case Keywords::K_RECORD:
                    $_eClassifier = $this->parseRecordTypeSpec();
                    break;
                case Keywords::K_TYPE:
                    $_eClassifier = $this->parseBasicTypeSpec();
                    break;
                case Keywords::K_ENUM:
                    $_eClassifier = $this->parseEnumTypeSpec();
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'class' | 'interface' | 'record' | 'type' | 'enum'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'class' | 'interface' | 'record' | 'type' | 'enum'");
        }

        $this->endRule(Rules::PACKAGE_TYPE_ELEMENT, $_eClassifier, "EClassifier", false);

        return $_eClassifier;
    }

    /*
     * @rule:
     * class_type_spec ::=
     *     class_type_def annotations_list ( '{' { class_type_element }* '}'
     *                                       | ';' ) .
     */
    private function parseClassTypeSpec(): EClassType
    {
        $stream = $this->getStream();

        $_eClassType = $this->createObject(ModelObject::EClassType);
        $this->setCurrentClassifier($_eClassType);

        $this->beginRule(Rules::CLASS_TYPE_SPEC, $_eClassType, "EClassType", true);

        $this->parseClassTypeDef($_eClassType);

        $this->parseAnnotationsList($_eClassType);

        if ($stream->test(Token::SYMBOL)) {
            switch ($stream->current()->value) {
                case '{':
                    $stream->expect(Token::SYMBOL, '{');

                    while ($stream->test(Token::IDENT)) {
                        $this->parseClassTypeElement($_eClassType);
                    }

                    $stream->expect(Token::SYMBOL, '}');
                    break;
                case ';':
                    $stream->expect(Token::SYMBOL, ';');
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'{' | ';'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'{' | ';'");
        }

        $this->endRule(Rules::CLASS_TYPE_SPEC, $_eClassType, "EClassType", true);

        return $_eClassType;
    }

    /*
     * @rule:
     * class_type_def ::=
     *     "class" name=IDENT [ class_details ] .
     */
    private function parseClassTypeDef(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::CLASS_TYPE_DEF, $_eClassType, "EClassType", false);

        $stream->expect(Token::IDENT, Keywords::K_CLASS);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eClassType->setName($_name);

        if ($stream->test(Token::IDENT, [Keywords::K_EXTENDS, Keywords::K_IMPLEMENTS, Keywords::K_IS])) {
            $this->parseClassDetails($_eClassType);
        }

        $this->endRule(Rules::CLASS_TYPE_DEF, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * class_details ::=
     *     class_extension [ interface_implementation ] [ normal_class_flags ]
     *     | interface_implementation [ any_class_flags ]
     *     | any_class_flags .
     */
    private function parseClassDetails(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::CLASS_DETAILS, $_eClassType, "EClassType", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_EXTENDS:
                    $this->parseClassExtension($_eClassType);

                    if ($stream->test(Token::IDENT, Keywords::K_IMPLEMENTS)) {
                        $this->parseInterfaceImplementation($_eClassType);
                    }

                    if ($stream->test(Token::IDENT, Keywords::K_IS)) {
                        $this->parseNormalClassFlags($_eClassType);
                    }
                    break;
                case Keywords::K_IMPLEMENTS:
                    $this->parseInterfaceImplementation($_eClassType);

                    if ($stream->test(Token::IDENT, Keywords::K_IS)) {
                        $this->parseAnyClassFlags($_eClassType);
                    }
                    break;
                case Keywords::K_IS:
                    $this->parseAnyClassFlags($_eClassType);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'extends' | 'implements' | 'is'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'extends' | 'implements' | 'is'");
        }

        $this->endRule(Rules::CLASS_DETAILS, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * class_extension ::=
     *     "extends" super_type=type_reference .
     */
    private function parseClassExtension(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::CLASS_EXTENSION, $_eClassType, "EClassType", false);

        $stream->expect(Token::IDENT, Keywords::K_EXTENDS);

        $_superType = $this->parseTypeReference();
        $_eClassType->setSuperType($_superType);

        $this->endRule(Rules::CLASS_EXTENSION, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * interface_implementation ::=
     *     "implements" interface=type_reference { ',' interface=type_reference }* .
     */
    private function parseInterfaceImplementation(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INTERFACE_IMPLEMENTATION, $_eClassType, "EClassType", false);

        $stream->expect(Token::IDENT, Keywords::K_IMPLEMENTS);

        $_interface = $this->parseTypeReference();
        $_eClassType->addToInterfaces($_interface);

        while ($stream->test(Token::SYMBOL, ',')) {
            $stream->expect(Token::SYMBOL, ',');

            $_interface = $this->parseTypeReference();
            $_eClassType->addToInterfaces($_interface);
        }

        $this->endRule(Rules::INTERFACE_IMPLEMENTATION, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * normal_class_flags ::=
     *     "is" normal_class_options .
     */
    private function parseNormalClassFlags(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::NORMAL_CLASS_FLAGS, $_eClassType, "EClassType", false);

        $stream->expect(Token::IDENT, Keywords::K_IS);

        $this->parseNormalClassOptions($_eClassType);

        $this->endRule(Rules::NORMAL_CLASS_FLAGS, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * any_class_flags ::=
     *     "is" ( normal_class_options
     *            | transient_class_options ) .
     */
    private function parseAnyClassFlags(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ANY_CLASS_FLAGS, $_eClassType, "EClassType", false);

        $stream->expect(Token::IDENT, Keywords::K_IS);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_FINAL:
                case Keywords::K_ABSTRACT:
                case Keywords::K_SINGLETON:
                    $this->parseNormalClassOptions($_eClassType);
                    break;
                case Keywords::K_TRANSIENT:
                    $this->parseTransientClassOptions($_eClassType);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'final' | 'abstract' | 'singleton' | 'transient'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'final' | 'abstract' | 'singleton' | 'transient'");
        }

        $this->endRule(Rules::ANY_CLASS_FLAGS, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * normal_class_options ::=
     *     ( final=is_final [ singleton=is_singleton ]
     *       | abstract=is_abstract
     *       | singleton=is_singleton ) .
     */
    private function parseNormalClassOptions(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::NORMAL_CLASS_OPTIONS, $_eClassType, "EClassType", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_FINAL:
                    $_final = $this->parseIsFinal();
                    $_eClassType->setFinal($_final);

                    if ($stream->test(Token::IDENT, Keywords::K_SINGLETON)) {
                        $_singleton = $this->parseIsSingleton();
                        $_eClassType->setSingleton($_singleton);
                    }
                    break;
                case Keywords::K_ABSTRACT:
                    $_abstract = $this->parseIsAbstract();
                    $_eClassType->setAbstract($_abstract);
                    break;
                case Keywords::K_SINGLETON:
                    $_singleton = $this->parseIsSingleton();
                    $_eClassType->setSingleton($_singleton);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'final' | 'abstract' | 'singleton'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'final' | 'abstract' | 'singleton'");
        }

        $this->endRule(Rules::NORMAL_CLASS_OPTIONS, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * transient_class_options ::=
     *     transient=is_transient [ normal_class_options ] .
     */
    private function parseTransientClassOptions(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::TRANSIENT_CLASS_OPTIONS, $_eClassType, "EClassType", false);

        $_transient = $this->parseIsTransient();
        $_eClassType->setTransient($_transient);

        if ($stream->test(Token::IDENT, [Keywords::K_FINAL, Keywords::K_ABSTRACT, Keywords::K_SINGLETON])) {
            $this->parseNormalClassOptions($_eClassType);
        }

        $this->endRule(Rules::TRANSIENT_CLASS_OPTIONS, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * class_type_element ::=
     *     ( class_type_member_decl
     *       | class_type_member_init ) ';' .
     */
    private function parseClassTypeElement(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::CLASS_TYPE_ELEMENT, $_eClassType, "EClassType", false);

        if ($stream->test(Token::IDENT)) {
            if ($stream->test(Token::SYMBOL, null, 1)) {
                switch ($stream->look(1)->value) {
                    case ':':
                    case '->':
                    case '=>':
                    case '->>':
                    case '(':
                        $this->parseClassTypeMemberDecl($_eClassType);
                        break;
                    case '=':
                    case '<-':
                        $this->parseClassTypeMemberInit($_eClassType);
                        break;
                    default:
                        $stream->unexpectedToken($stream->look(1), "':' | '->' | '=>' | '->>' | '(' | '=' | '<-'");
                }
            } else {
                $stream->unexpectedToken($stream->look(1), "':' | '->' | '=>' | '->>' | '(' | '=' | '<-'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'IDENT'");
        }

        $stream->expect(Token::SYMBOL, ';');

        $this->endRule(Rules::CLASS_TYPE_ELEMENT, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * class_type_member_decl ::=
     *     attribute=attribute_spec
     *     | reference=reference_spec
     *     | operation=operation_spec .
     */
    private function parseClassTypeMemberDecl(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::CLASS_TYPE_MEMBER_DECL, $_eClassType, "EClassType", false);

        if ($stream->test(Token::IDENT)) {
            if ($stream->test(Token::SYMBOL, null, 1)) {
                switch ($stream->look(1)->value) {
                    case ':':
                        $_attribute = $this->parseAttributeSpec();
                        if (!is_null($_eClassType->findInAttributes($_attribute->getName()))) {
                            $this->uniquenessError($_attribute, "attributes", $_attribute->getName());
                        }
                        $_eClassType->addToAttributes($_attribute);
                        break;
                    case '->':
                    case '=>':
                    case '->>':
                        $_reference = $this->parseReferenceSpec();
                        if (!is_null($_eClassType->findInReferences($_reference->getName()))) {
                            $this->uniquenessError($_reference, "references", $_reference->getName());
                        }
                        $_eClassType->addToReferences($_reference);
                        break;
                    case '(':
                        $_operation = $this->parseOperationSpec();
                        if (!is_null($_eClassType->findInOperations($_operation->getName()))) {
                            $this->uniquenessError($_operation, "operations", $_operation->getName());
                        }
                        $_eClassType->addToOperations($_operation);
                        break;
                    default:
                        $stream->unexpectedToken($stream->look(1), "':' | '->' | '=>' | '->>' | '('");
                }
            } else {
                $stream->unexpectedToken($stream->look(1), "':' | '->' | '=>' | '->>' | '('");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'IDENT'");
        }

        $this->endRule(Rules::CLASS_TYPE_MEMBER_DECL, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * class_type_member_init ::=
     *     attribute_init=attribute_init
     *     | reference_init=reference_init .
     */
    private function parseClassTypeMemberInit(EClassType $_eClassType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::CLASS_TYPE_MEMBER_INIT, $_eClassType, "EClassType", false);

        if ($stream->test(Token::IDENT)) {
            if ($stream->test(Token::SYMBOL, null, 1)) {
                switch ($stream->look(1)->value) {
                    case '=':
                        $_attributeInit = $this->parseAttributeInit();
                        if (!is_null($_eClassType->findInAttributeInits($_attributeInit->getName()))) {
                            $this->uniquenessError($_attributeInit, "attributeInits", $_attributeInit->getName());
                        }
                        $_eClassType->addToAttributeInits($_attributeInit);
                        break;
                    case '<-':
                        $_referenceInit = $this->parseReferenceInit();
                        if (!is_null($_eClassType->findInReferenceInits($_referenceInit->getName()))) {
                            $this->uniquenessError($_referenceInit, "referenceInits", $_referenceInit->getName());
                        }
                        $_eClassType->addToReferenceInits($_referenceInit);
                        break;
                    default:
                        $stream->unexpectedToken($stream->look(1), "'=' | '<-'");
                }
            } else {
                $stream->unexpectedToken($stream->look(1), "'=' | '<-'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'IDENT'");
        }

        $this->endRule(Rules::CLASS_TYPE_MEMBER_INIT, $_eClassType, "EClassType", false);
    }

    /*
     * @rule:
     * structural_element_options ::=
     *     transient=is_transient [ derived=is_derived ] [ permission_kind=permission_spec ]
     *     | derived=is_derived [ permission_kind=permission_spec ]
     *     | permission_kind=permission_spec .
     */
    private function parseStructuralElementOptions(EStructuralElement $_eStructuralElement): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::STRUCTURAL_ELEMENT_OPTIONS, $_eStructuralElement, "EStructuralElement", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_TRANSIENT:
                    $_transient = $this->parseIsTransient();
                    $_eStructuralElement->setTransient($_transient);

                    if ($stream->test(Token::IDENT, Keywords::K_DERIVED)) {
                        $_derived = $this->parseIsDerived();
                        $_eStructuralElement->setDerived($_derived);
                    }

                    if ($stream->test(Token::IDENT, [Keywords::K_READONLY, Keywords::K_WRITEONLY])) {
                        $_permissionKind = $this->parsePermissionSpec();
                        $_eStructuralElement->setPermissionKind($_permissionKind);
                    }
                    break;
                case Keywords::K_DERIVED:
                    $_derived = $this->parseIsDerived();
                    $_eStructuralElement->setDerived($_derived);

                    if ($stream->test(Token::IDENT, [Keywords::K_READONLY, Keywords::K_WRITEONLY])) {
                        $_permissionKind = $this->parsePermissionSpec();
                        $_eStructuralElement->setPermissionKind($_permissionKind);
                    }
                    break;
                case Keywords::K_READONLY:
                case Keywords::K_WRITEONLY:
                    $_permissionKind = $this->parsePermissionSpec();
                    $_eStructuralElement->setPermissionKind($_permissionKind);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'transient' | 'derived' | 'readonly' | 'writeonly'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'transient' | 'derived' | 'readonly' | 'writeonly'");
        }

        $this->endRule(Rules::STRUCTURAL_ELEMENT_OPTIONS, $_eStructuralElement, "EStructuralElement", false);
    }

    /*
     * @rule:
     * attribute_spec ::=
     *     attribute_def annotations_list .
     */
    private function parseAttributeSpec(): EAttribute
    {
        $stream = $this->getStream();

        $_eAttribute = $this->createObject(ModelObject::EAttribute);
        $this->setCurrentAttribute($_eAttribute);

        $this->beginRule(Rules::ATTRIBUTE_SPEC, $_eAttribute, "EAttribute", true);

        $this->parseAttributeDef($_eAttribute);

        $this->parseAnnotationsList($_eAttribute);

        $this->endRule(Rules::ATTRIBUTE_SPEC, $_eAttribute, "EAttribute", true);
        $this->setCurrentAttribute(null);

        return $_eAttribute;
    }

    /*
     * @rule:
     * attribute_def ::=
     *     attribute_element [ init_value=attribute_inline_value
     *                         | attribute_options ] .
     */
    private function parseAttributeDef(EAttribute $_eAttribute): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ATTRIBUTE_DEF, $_eAttribute, "EAttribute", false);

        $this->parseAttributeElement($_eAttribute);

        if ((($stream->test(Token::SYMBOL, '=')) or
        ($stream->test(Token::IDENT, [Keywords::K_ALIAS, Keywords::K_IS])))) {
            switch ($stream->current()->type) {
                case Token::SYMBOL:
                    if ($stream->test(Token::SYMBOL, '=')) {
                        $_initValue = $this->parseAttributeInlineValue();
                        $_eAttribute->setInitValue($_initValue);
                    } else {
                        $stream->unexpectedToken($stream->current(), "'=' | 'alias' | 'is'");
                    }
                    break;
                case Token::IDENT:
                    switch ($stream->current()->value) {
                        case Keywords::K_ALIAS:
                        case Keywords::K_IS:
                            $this->parseAttributeOptions($_eAttribute);
                            break;
                        default:
                            $stream->unexpectedToken($stream->current(), "'=' | 'alias' | 'is'");
                    }
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'=' | 'alias' | 'is'");
            }
        }

        $this->endRule(Rules::ATTRIBUTE_DEF, $_eAttribute, "EAttribute", false);
    }

    /*
     * @rule:
     * attribute_element ::=
     *     name=IDENT ':' element_type .
     */
    private function parseAttributeElement(EAttribute $_eAttribute): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ATTRIBUTE_ELEMENT, $_eAttribute, "EAttribute", false);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eAttribute->setName($_name);

        $stream->expect(Token::SYMBOL, ':');

        $this->parseElementType($_eAttribute);

        $this->endRule(Rules::ATTRIBUTE_ELEMENT, $_eAttribute, "EAttribute", false);
    }

    /*
     * @rule:
     * attribute_options ::=
     *     alias_spec [ attribute_flags ]
     *     | attribute_flags .
     */
    private function parseAttributeOptions(EAttribute $_eAttribute): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ATTRIBUTE_OPTIONS, $_eAttribute, "EAttribute", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_ALIAS:
                    $this->parseAliasSpec($_eAttribute);

                    if ($stream->test(Token::IDENT, Keywords::K_IS)) {
                        $this->parseAttributeFlags($_eAttribute);
                    }
                    break;
                case Keywords::K_IS:
                    $this->parseAttributeFlags($_eAttribute);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'alias' | 'is'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'alias' | 'is'");
        }

        $this->endRule(Rules::ATTRIBUTE_OPTIONS, $_eAttribute, "EAttribute", false);
    }

    /*
     * @rule:
     * attribute_flags ::=
     *     "is" ( visibility=visibility_kind [ structural_element_options ]
     *            | structural_element_options ) .
     */
    private function parseAttributeFlags(EAttribute $_eAttribute): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ATTRIBUTE_FLAGS, $_eAttribute, "EAttribute", false);

        $stream->expect(Token::IDENT, Keywords::K_IS);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_INTERNAL:
                case Keywords::K_PUBLIC:
                case Keywords::K_PROTECTED:
                case Keywords::K_PRIVATE:
                    $_visibility = $this->parseVisibilityKind();
                    $_eAttribute->setVisibility($_visibility);

                    if ($stream->test(Token::IDENT, [Keywords::K_TRANSIENT, Keywords::K_DERIVED, Keywords::K_READONLY, Keywords::K_WRITEONLY])) {
                        $this->parseStructuralElementOptions($_eAttribute);
                    }
                    break;
                case Keywords::K_TRANSIENT:
                case Keywords::K_DERIVED:
                case Keywords::K_READONLY:
                case Keywords::K_WRITEONLY:
                    $this->parseStructuralElementOptions($_eAttribute);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'internal' | 'public' | 'protected' | 'private' | 'transient' | 'derived' | 'readonly' | 'writeonly'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'internal' | 'public' | 'protected' | 'private' | 'transient' | 'derived' | 'readonly' | 'writeonly'");
        }

        $this->endRule(Rules::ATTRIBUTE_FLAGS, $_eAttribute, "EAttribute", false);
    }

    /*
     * @rule:
     * alias_spec ::=
     *     alias=is_alias alias_member=IDENT '.' alias_field=IDENT .
     */
    private function parseAliasSpec(EAttribute $_eAttribute): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ALIAS_SPEC, $_eAttribute, "EAttribute", false);

        $_alias = $this->parseIsAlias();
        $_eAttribute->setAlias($_alias);

        $_aliasMember = $stream->expect(Token::IDENT)->value;
        $_eAttribute->setAliasMember($_aliasMember);

        $stream->expect(Token::SYMBOL, '.');

        $_aliasField = $stream->expect(Token::IDENT)->value;
        $_eAttribute->setAliasField($_aliasField);

        $this->endRule(Rules::ALIAS_SPEC, $_eAttribute, "EAttribute", false);
    }

    /*
     * @rule:
     * reference_spec ::=
     *     reference_def annotations_list .
     */
    private function parseReferenceSpec(): EReference
    {
        $stream = $this->getStream();

        $_eReference = $this->createObject(ModelObject::EReference);
        $this->setCurrentReference($_eReference);

        $this->beginRule(Rules::REFERENCE_SPEC, $_eReference, "EReference", true);

        $this->parseReferenceDef($_eReference);

        $this->parseAnnotationsList($_eReference);

        $this->endRule(Rules::REFERENCE_SPEC, $_eReference, "EReference", true);
        $this->setCurrentReference(null);

        return $_eReference;
    }

    /*
     * @rule:
     * reference_def ::=
     *     reference_element [ init_value=reference_inline_value
     *                         | reference_options ] .
     */
    private function parseReferenceDef(EReference $_eReference): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::REFERENCE_DEF, $_eReference, "EReference", false);

        $this->parseReferenceElement($_eReference);

        if ((($stream->test(Token::SYMBOL, '<-')) or
        ($stream->test(Token::IDENT, [Keywords::K_REFINES, Keywords::K_IS])))) {
            switch ($stream->current()->type) {
                case Token::SYMBOL:
                    if ($stream->test(Token::SYMBOL, '<-')) {
                        $_initValue = $this->parseReferenceInlineValue();
                        $_eReference->setInitValue($_initValue);
                    } else {
                        $stream->unexpectedToken($stream->current(), "'<-' | 'refines' | 'is'");
                    }
                    break;
                case Token::IDENT:
                    switch ($stream->current()->value) {
                        case Keywords::K_REFINES:
                        case Keywords::K_IS:
                            $this->parseReferenceOptions($_eReference);
                            break;
                        default:
                            $stream->unexpectedToken($stream->current(), "'<-' | 'refines' | 'is'");
                    }
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'<-' | 'refines' | 'is'");
            }
        }

        $this->endRule(Rules::REFERENCE_DEF, $_eReference, "EReference", false);
    }

    /*
     * @rule:
     * reference_element ::=
     *     name=IDENT relation_kind=relation_kind [ reference_target ] element_type .
     */
    private function parseReferenceElement(EReference $_eReference): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::REFERENCE_ELEMENT, $_eReference, "EReference", false);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eReference->setName($_name);

        $_relationKind = $this->parseRelationKind();
        $_eReference->setRelationKind($_relationKind);

        if ($stream->test(Token::IDENT) and $stream->test(Token::SYMBOL, ':', 1)) {
            $this->parseReferenceTarget($_eReference);
        }

        $this->parseElementType($_eReference);

        $this->endRule(Rules::REFERENCE_ELEMENT, $_eReference, "EReference", false);
    }

    /*
     * @rule:
     * relation_kind ::=
     *     '->'
     *     | '=>'
     *     | '->>' .
     */
    private function parseRelationKind(): int
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::RELATION_KIND, null, "int", false);

        if ($stream->test(Token::SYMBOL)) {
            switch ($stream->current()->value) {
                case '->':
                    $stream->expect(Token::SYMBOL, '->');
                    $_relationKind = ReferenceRelationship::Normal;
                    break;
                case '=>':
                    $stream->expect(Token::SYMBOL, '=>');
                    $_relationKind = ReferenceRelationship::Containment;
                    break;
                case '->>':
                    $stream->expect(Token::SYMBOL, '->>');
                    $_relationKind = ReferenceRelationship::Owner;
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'->' | '=>' | '->>'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'->' | '=>' | '->>'");
        }

        $this->endRule(Rules::RELATION_KIND, null, "int", false);

        return (int)$_relationKind;
    }

    /*
     * @rule:
     * reference_target ::=
     *     target=IDENT ':' .
     */
    private function parseReferenceTarget(EReference $_eReference): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::REFERENCE_TARGET, $_eReference, "EReference", false);

        $_target = $stream->expect(Token::IDENT)->value;
        $_eReference->setTarget($_target);

        $stream->expect(Token::SYMBOL, ':');

        $this->endRule(Rules::REFERENCE_TARGET, $_eReference, "EReference", false);
    }

    /*
     * @rule:
     * reference_options ::=
     *     refinement_spec [ reference_flags ]
     *     | reference_flags .
     */
    private function parseReferenceOptions(EReference $_eReference): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::REFERENCE_OPTIONS, $_eReference, "EReference", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_REFINES:
                    $this->parseRefinementSpec($_eReference);

                    if ($stream->test(Token::IDENT, Keywords::K_IS)) {
                        $this->parseReferenceFlags($_eReference);
                    }
                    break;
                case Keywords::K_IS:
                    $this->parseReferenceFlags($_eReference);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'refines' | 'is'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'refines' | 'is'");
        }

        $this->endRule(Rules::REFERENCE_OPTIONS, $_eReference, "EReference", false);
    }

    /*
     * @rule:
     * reference_flags ::=
     *     "is" ( visibility=visibility_kind [ structural_element_options ]
     *            | structural_element_options
     *            | resolution_kind=reference_resolution_kind ) .
     */
    private function parseReferenceFlags(EReference $_eReference): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::REFERENCE_FLAGS, $_eReference, "EReference", false);

        $stream->expect(Token::IDENT, Keywords::K_IS);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_INTERNAL:
                case Keywords::K_PUBLIC:
                case Keywords::K_PROTECTED:
                case Keywords::K_PRIVATE:
                    $_visibility = $this->parseVisibilityKind();
                    $_eReference->setVisibility($_visibility);

                    if ($stream->test(Token::IDENT, [Keywords::K_TRANSIENT, Keywords::K_DERIVED, Keywords::K_READONLY, Keywords::K_WRITEONLY])) {
                        $this->parseStructuralElementOptions($_eReference);
                    }
                    break;
                case Keywords::K_TRANSIENT:
                case Keywords::K_DERIVED:
                case Keywords::K_READONLY:
                case Keywords::K_WRITEONLY:
                    $this->parseStructuralElementOptions($_eReference);
                    break;
                case Keywords::K_VOLATILE:
                case Keywords::K_LAZY:
                    $_resolutionKind = $this->parseReferenceResolutionKind();
                    $_eReference->setResolutionKind($_resolutionKind);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'internal' | 'public' | 'protected' | 'private' | 'transient' | 'derived' | 'readonly' | 'writeonly' | 'volatile' | 'lazy'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'internal' | 'public' | 'protected' | 'private' | 'transient' | 'derived' | 'readonly' | 'writeonly' | 'volatile' | 'lazy'");
        }

        $this->endRule(Rules::REFERENCE_FLAGS, $_eReference, "EReference", false);
    }

    /*
     * @rule:
     * reference_resolution_kind ::=
     *     "volatile"
     *     | "lazy" .
     */
    private function parseReferenceResolutionKind(): int
    {
        $stream = $this->getStream();

        $_referenceResolutionKind = ReferenceResolution::Immediate;
        $this->beginRule(Rules::REFERENCE_RESOLUTION_KIND, null, "int", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_VOLATILE:
                    $stream->expect(Token::IDENT, Keywords::K_VOLATILE);
                    $_referenceResolutionKind = ReferenceResolution::Volatile;
                    break;
                case Keywords::K_LAZY:
                    $stream->expect(Token::IDENT, Keywords::K_LAZY);
                    $_referenceResolutionKind = ReferenceResolution::Lazy;
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'volatile' | 'lazy'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'volatile' | 'lazy'");
        }

        $this->endRule(Rules::REFERENCE_RESOLUTION_KIND, null, "int", false);

        return (int)$_referenceResolutionKind;
    }

    /*
     * @rule:
     * refinement_spec ::=
     *     refinement=is_refinement refined_reference=IDENT .
     */
    private function parseRefinementSpec(EReference $_eReference): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::REFINEMENT_SPEC, $_eReference, "EReference", false);

        $_refinement = $this->parseIsRefinement();
        $_eReference->setRefinement($_refinement);

        $_refinedReference = $stream->expect(Token::IDENT)->value;
        $_eReference->setRefinedReference($_refinedReference);

        $this->endRule(Rules::REFINEMENT_SPEC, $_eReference, "EReference", false);
    }

    /*
     * @rule:
     * operation_spec ::=
     *     operation_def annotations_list .
     */
    private function parseOperationSpec(): EOperation
    {
        $stream = $this->getStream();

        $_eOperation = $this->createObject(ModelObject::EOperation);
        $this->setCurrentOperation($_eOperation);

        $this->beginRule(Rules::OPERATION_SPEC, $_eOperation, "EOperation", true);

        $this->parseOperationDef($_eOperation);

        $this->parseAnnotationsList($_eOperation);

        $this->endRule(Rules::OPERATION_SPEC, $_eOperation, "EOperation", true);
        $this->setCurrentOperation(null);

        return $_eOperation;
    }

    /*
     * @rule:
     * operation_def ::=
     *     operation_element [ operation_flags ] .
     */
    private function parseOperationDef(EOperation $_eOperation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::OPERATION_DEF, $_eOperation, "EOperation", false);

        $this->parseOperationElement($_eOperation);

        if ($stream->test(Token::IDENT, Keywords::K_IS)) {
            $this->parseOperationFlags($_eOperation);
        }

        $this->endRule(Rules::OPERATION_DEF, $_eOperation, "EOperation", false);
    }

    /*
     * @rule:
     * operation_element ::=
     *     name=IDENT parameter_list [ returned_type ] .
     */
    private function parseOperationElement(EOperation $_eOperation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::OPERATION_ELEMENT, $_eOperation, "EOperation", false);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eOperation->setName($_name);

        $this->parseParameterList($_eOperation);

        if ($stream->test(Token::SYMBOL, [':', '->'])) {
            $this->parseReturnedType($_eOperation);
        }

        $this->endRule(Rules::OPERATION_ELEMENT, $_eOperation, "EOperation", false);
    }

    /*
     * @rule:
     * parameter_list ::=
     *     '(' [ parameter=parameter_spec { ',' parameter=parameter_spec }* ] ')' .
     */
    private function parseParameterList(EOperation $_eOperation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::PARAMETER_LIST, $_eOperation, "EOperation", false);

        $stream->expect(Token::SYMBOL, '(');

        if ((($stream->test(Token::IDENT, [Keywords::K_IN, Keywords::K_INOUT, Keywords::K_OUT])) or
        ($stream->test(Token::IDENT)))) {
            $_parameter = $this->parseParameterSpec();
            if (!is_null($_eOperation->findInParameters($_parameter->getName()))) {
                $this->uniquenessError($_parameter, "parameters", $_parameter->getName());
            }
            $_eOperation->addToParameters($_parameter);

            while ($stream->test(Token::SYMBOL, ',')) {
                $stream->expect(Token::SYMBOL, ',');

                $_parameter = $this->parseParameterSpec();
                if (!is_null($_eOperation->findInParameters($_parameter->getName()))) {
                    $this->uniquenessError($_parameter, "parameters", $_parameter->getName());
                }
                $_eOperation->addToParameters($_parameter);
            }
        }

        $stream->expect(Token::SYMBOL, ')');

        $this->endRule(Rules::PARAMETER_LIST, $_eOperation, "EOperation", false);
    }

    /*
     * @rule:
     * parameter_spec ::=
     *     [ direction=direction_kind ] name=IDENT data_kind=data_kind element_type [ default_value=parameter_inline_value ] .
     */
    private function parseParameterSpec(): EParameter
    {
        $stream = $this->getStream();

        $_eParameter = $this->createObject(ModelObject::EParameter);
        $this->beginRule(Rules::PARAMETER_SPEC, $_eParameter, "EParameter", true);

        if ((($stream->test(Token::IDENT, Keywords::K_IN) and $stream->test(Token::IDENT, null, 1)) or
        ($stream->test(Token::IDENT, Keywords::K_INOUT) and $stream->test(Token::IDENT, null, 1)) or
        ($stream->test(Token::IDENT, Keywords::K_OUT) and $stream->test(Token::IDENT, null, 1)))) {
            $_direction = $this->parseDirectionKind();
            $_eParameter->setDirection($_direction);
        }

        $_name = $stream->expect(Token::IDENT)->value;
        $_eParameter->setName($_name);

        $_dataKind = $this->parseDataKind();
        $_eParameter->setDataKind($_dataKind);

        $this->parseElementType($_eParameter);

        if ($stream->test(Token::SYMBOL, '=')) {
            $_defaultValue = $this->parseParameterInlineValue();
            $_eParameter->setDefaultValue($_defaultValue);
        }

        $this->endRule(Rules::PARAMETER_SPEC, $_eParameter, "EParameter", true);

        return $_eParameter;
    }

    /*
     * @rule:
     * direction_kind ::=
     *     "in"
     *     | "inout"
     *     | "out" .
     */
    private function parseDirectionKind(): int
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::DIRECTION_KIND, null, "int", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_IN:
                    $stream->expect(Token::IDENT, Keywords::K_IN);
                    $_directionKind = ParameterDirection::In;
                    break;
                case Keywords::K_INOUT:
                    $stream->expect(Token::IDENT, Keywords::K_INOUT);
                    $_directionKind = ParameterDirection::Inout;
                    break;
                case Keywords::K_OUT:
                    $stream->expect(Token::IDENT, Keywords::K_OUT);
                    $_directionKind = ParameterDirection::Out;
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'in' | 'inout' | 'out'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'in' | 'inout' | 'out'");
        }

        $this->endRule(Rules::DIRECTION_KIND, null, "int", false);

        return (int)$_directionKind;
    }

    /*
     * @rule:
     * data_kind ::=
     *     ':'
     *     | '->' .
     */
    private function parseDataKind(): int
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::DATA_KIND, null, "int", false);

        if ($stream->test(Token::SYMBOL)) {
            switch ($stream->current()->value) {
                case ':':
                    $stream->expect(Token::SYMBOL, ':');
                    $_dataKind = DataKind::Value;
                    break;
                case '->':
                    $stream->expect(Token::SYMBOL, '->');
                    $_dataKind = DataKind::Reference;
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "':' | '->'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "':' | '->'");
        }

        $this->endRule(Rules::DATA_KIND, null, "int", false);

        return (int)$_dataKind;
    }

    /*
     * @rule:
     * returned_type ::=
     *     return_kind=data_kind element_type .
     */
    private function parseReturnedType(EOperation $_eOperation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::RETURNED_TYPE, $_eOperation, "EOperation", false);

        $_returnKind = $this->parseDataKind();
        $_eOperation->setReturnKind($_returnKind);

        $this->parseElementType($_eOperation);

        $this->endRule(Rules::RETURNED_TYPE, $_eOperation, "EOperation", false);
    }

    /*
     * @rule:
     * operation_flags ::=
     *     "is" [ visibility=visibility_kind ] ( extension_options [ static=is_static ]
     *                                           | static=is_static [ extension_options ] ) .
     */
    private function parseOperationFlags(EOperation $_eOperation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::OPERATION_FLAGS, $_eOperation, "EOperation", false);

        $stream->expect(Token::IDENT, Keywords::K_IS);

        if ($stream->test(Token::IDENT, [Keywords::K_INTERNAL, Keywords::K_PUBLIC, Keywords::K_PROTECTED, Keywords::K_PRIVATE])) {
            $_visibility = $this->parseVisibilityKind();
            $_eOperation->setVisibility($_visibility);
        }

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_FINAL:
                case Keywords::K_ABSTRACT:
                    $this->parseExtensionOptions($_eOperation);

                    if ($stream->test(Token::IDENT, Keywords::K_STATIC)) {
                        $_static = $this->parseIsStatic();
                        $_eOperation->setStatic($_static);
                    }
                    break;
                case Keywords::K_STATIC:
                    $_static = $this->parseIsStatic();
                    $_eOperation->setStatic($_static);

                    if ($stream->test(Token::IDENT, [Keywords::K_FINAL, Keywords::K_ABSTRACT])) {
                        $this->parseExtensionOptions($_eOperation);
                    }
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'final' | 'abstract' | 'static'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'final' | 'abstract' | 'static'");
        }

        $this->endRule(Rules::OPERATION_FLAGS, $_eOperation, "EOperation", false);
    }

    /*
     * @rule:
     * extension_options ::=
     *     final=is_final
     *     | abstract=is_abstract .
     */
    private function parseExtensionOptions(EOperation $_eOperation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::EXTENSION_OPTIONS, $_eOperation, "EOperation", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_FINAL:
                    $_final = $this->parseIsFinal();
                    $_eOperation->setFinal($_final);
                    break;
                case Keywords::K_ABSTRACT:
                    $_abstract = $this->parseIsAbstract();
                    $_eOperation->setAbstract($_abstract);
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'final' | 'abstract'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'final' | 'abstract'");
        }

        $this->endRule(Rules::EXTENSION_OPTIONS, $_eOperation, "EOperation", false);
    }

    /*
     * @rule:
     * interface_spec ::=
     *     interface_def annotations_list '{' { interface_element }* '}' .
     */
    private function parseInterfaceSpec(): EInterfaceType
    {
        $stream = $this->getStream();

        $_eInterfaceType = $this->createObject(ModelObject::EInterfaceType);
        $this->setCurrentClassifier($_eInterfaceType);

        $this->beginRule(Rules::INTERFACE_SPEC, $_eInterfaceType, "EInterfaceType", true);

        $this->parseInterfaceDef($_eInterfaceType);

        $this->parseAnnotationsList($_eInterfaceType);

        $stream->expect(Token::SYMBOL, '{');

        while ($stream->test(Token::IDENT)) {
            $this->parseInterfaceElement($_eInterfaceType);
        }

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::INTERFACE_SPEC, $_eInterfaceType, "EInterfaceType", true);

        return $_eInterfaceType;
    }

    /*
     * @rule:
     * interface_def ::=
     *     "interface" name=IDENT [ interface_extension ] [ interface_flags ] .
     */
    private function parseInterfaceDef(EInterfaceType $_eInterfaceType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INTERFACE_DEF, $_eInterfaceType, "EInterfaceType", false);

        $stream->expect(Token::IDENT, Keywords::K_INTERFACE);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eInterfaceType->setName($_name);

        if ($stream->test(Token::IDENT, Keywords::K_EXTENDS)) {
            $this->parseInterfaceExtension($_eInterfaceType);
        }

        if ($stream->test(Token::IDENT, Keywords::K_IS)) {
            $this->parseInterfaceFlags($_eInterfaceType);
        }

        $this->endRule(Rules::INTERFACE_DEF, $_eInterfaceType, "EInterfaceType", false);
    }

    /*
     * @rule:
     * interface_extension ::=
     *     "extends" super_type=type_reference .
     */
    private function parseInterfaceExtension(EInterfaceType $_eInterfaceType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INTERFACE_EXTENSION, $_eInterfaceType, "EInterfaceType", false);

        $stream->expect(Token::IDENT, Keywords::K_EXTENDS);

        $_superType = $this->parseTypeReference();
        $_eInterfaceType->setSuperType($_superType);

        $this->endRule(Rules::INTERFACE_EXTENSION, $_eInterfaceType, "EInterfaceType", false);
    }

    /*
     * @rule:
     * interface_flags ::=
     *     "is" virtual=is_virtual .
     */
    private function parseInterfaceFlags(EInterfaceType $_eInterfaceType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INTERFACE_FLAGS, $_eInterfaceType, "EInterfaceType", false);

        $stream->expect(Token::IDENT, Keywords::K_IS);

        $_virtual = $this->parseIsVirtual();
        $_eInterfaceType->setVirtual($_virtual);

        $this->endRule(Rules::INTERFACE_FLAGS, $_eInterfaceType, "EInterfaceType", false);
    }

    /*
     * @rule:
     * interface_element ::=
     *     operation=interface_operation_spec ';' .
     */
    private function parseInterfaceElement(EInterfaceType $_eInterfaceType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INTERFACE_ELEMENT, $_eInterfaceType, "EInterfaceType", false);

        $_operation = $this->parseInterfaceOperationSpec();
        if (!is_null($_eInterfaceType->findInOperations($_operation->getName()))) {
            $this->uniquenessError($_operation, "operations", $_operation->getName());
        }
        $_eInterfaceType->addToOperations($_operation);

        $stream->expect(Token::SYMBOL, ';');

        $this->endRule(Rules::INTERFACE_ELEMENT, $_eInterfaceType, "EInterfaceType", false);
    }

    /*
     * @rule:
     * interface_operation_spec ::=
     *     interface_operation_def annotations_list .
     */
    private function parseInterfaceOperationSpec(): EOperation
    {
        $stream = $this->getStream();

        $_eOperation = $this->createObject(ModelObject::EOperation);
        $this->setCurrentOperation($_eOperation);

        $this->beginRule(Rules::INTERFACE_OPERATION_SPEC, $_eOperation, "EOperation", true);

        $this->parseInterfaceOperationDef($_eOperation);

        $this->parseAnnotationsList($_eOperation);

        $this->endRule(Rules::INTERFACE_OPERATION_SPEC, $_eOperation, "EOperation", true);
        $this->setCurrentOperation(null);

        return $_eOperation;
    }

    /*
     * @rule:
     * interface_operation_def ::=
     *     operation_element .
     */
    private function parseInterfaceOperationDef(EOperation $_eOperation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INTERFACE_OPERATION_DEF, $_eOperation, "EOperation", false);

        $this->parseOperationElement($_eOperation);

        $this->endRule(Rules::INTERFACE_OPERATION_DEF, $_eOperation, "EOperation", false);
    }

    /*
     * @rule:
     * record_type_spec ::=
     *     record_type_def annotations_list '{' { record_type_element }+ '}' .
     */
    private function parseRecordTypeSpec(): ERecordType
    {
        $stream = $this->getStream();

        $_eRecordType = $this->createObject(ModelObject::ERecordType);
        $this->setCurrentClassifier($_eRecordType);

        $this->beginRule(Rules::RECORD_TYPE_SPEC, $_eRecordType, "ERecordType", true);

        $this->parseRecordTypeDef($_eRecordType);

        $this->parseAnnotationsList($_eRecordType);

        $stream->expect(Token::SYMBOL, '{');

        do {
            $this->parseRecordTypeElement($_eRecordType);
        } while ($stream->test(Token::IDENT));

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::RECORD_TYPE_SPEC, $_eRecordType, "ERecordType", true);

        return $_eRecordType;
    }

    /*
     * @rule:
     * record_type_def ::=
     *     "record" name=IDENT .
     */
    private function parseRecordTypeDef(ERecordType $_eRecordType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::RECORD_TYPE_DEF, $_eRecordType, "ERecordType", false);

        $stream->expect(Token::IDENT, Keywords::K_RECORD);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eRecordType->setName($_name);

        $this->endRule(Rules::RECORD_TYPE_DEF, $_eRecordType, "ERecordType", false);
    }

    /*
     * @rule:
     * record_type_element ::=
     *     ( record_type_member_decl
     *       | record_type_member_init ) .
     */
    private function parseRecordTypeElement(ERecordType $_eRecordType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::RECORD_TYPE_ELEMENT, $_eRecordType, "ERecordType", false);

        if ($stream->test(Token::IDENT)) {
            if ($stream->test(Token::SYMBOL, null, 1)) {
                switch ($stream->look(1)->value) {
                    case ':':
                    case '(':
                        $this->parseRecordTypeMemberDecl($_eRecordType);
                        break;
                    case '=':
                        $this->parseRecordTypeMemberInit($_eRecordType);
                        break;
                    default:
                        $stream->unexpectedToken($stream->look(1), "':' | '(' | '='");
                }
            } else {
                $stream->unexpectedToken($stream->look(1), "':' | '(' | '='");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'IDENT'");
        }

        $this->endRule(Rules::RECORD_TYPE_ELEMENT, $_eRecordType, "ERecordType", false);
    }

    /*
     * @rule:
     * record_type_member_decl ::=
     *     ( attribute=attribute_spec
     *       | operation=operation_spec ) ';' .
     */
    private function parseRecordTypeMemberDecl(ERecordType $_eRecordType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::RECORD_TYPE_MEMBER_DECL, $_eRecordType, "ERecordType", false);

        if ($stream->test(Token::IDENT)) {
            if ($stream->test(Token::SYMBOL, null, 1)) {
                switch ($stream->look(1)->value) {
                    case ':':
                        $_attribute = $this->parseAttributeSpec();
                        if (!is_null($_eRecordType->findInAttributes($_attribute->getName()))) {
                            $this->uniquenessError($_attribute, "attributes", $_attribute->getName());
                        }
                        $_eRecordType->addToAttributes($_attribute);
                        break;
                    case '(':
                        $_operation = $this->parseOperationSpec();
                        if (!is_null($_eRecordType->findInOperations($_operation->getName()))) {
                            $this->uniquenessError($_operation, "operations", $_operation->getName());
                        }
                        $_eRecordType->addToOperations($_operation);
                        break;
                    default:
                        $stream->unexpectedToken($stream->look(1), "':' | '('");
                }
            } else {
                $stream->unexpectedToken($stream->look(1), "':' | '('");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'IDENT'");
        }

        $stream->expect(Token::SYMBOL, ';');

        $this->endRule(Rules::RECORD_TYPE_MEMBER_DECL, $_eRecordType, "ERecordType", false);
    }

    /*
     * @rule:
     * record_type_member_init ::=
     *     attribute_init=attribute_init ';' .
     */
    private function parseRecordTypeMemberInit(ERecordType $_eRecordType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::RECORD_TYPE_MEMBER_INIT, $_eRecordType, "ERecordType", false);

        $_attributeInit = $this->parseAttributeInit();
        if (!is_null($_eRecordType->findInAttributeInits($_attributeInit->getName()))) {
            $this->uniquenessError($_attributeInit, "attributeInits", $_attributeInit->getName());
        }
        $_eRecordType->addToAttributeInits($_attributeInit);

        $stream->expect(Token::SYMBOL, ';');

        $this->endRule(Rules::RECORD_TYPE_MEMBER_INIT, $_eRecordType, "ERecordType", false);
    }

    /*
     * @rule:
     * basic_type_spec ::=
     *     basic_type_def annotations_list '{' { basic_type_element }+ '}' .
     */
    private function parseBasicTypeSpec(): EBasicType
    {
        $stream = $this->getStream();

        $_eBasicType = $this->createObject(ModelObject::EBasicType);
        $this->setCurrentClassifier($_eBasicType);

        $this->beginRule(Rules::BASIC_TYPE_SPEC, $_eBasicType, "EBasicType", true);

        $this->parseBasicTypeDef($_eBasicType);

        $this->parseAnnotationsList($_eBasicType);

        $stream->expect(Token::SYMBOL, '{');

        do {
            $this->parseBasicTypeElement($_eBasicType);
        } while ($stream->test(Token::IDENT, Keywords::K_IN));

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::BASIC_TYPE_SPEC, $_eBasicType, "EBasicType", true);

        return $_eBasicType;
    }

    /*
     * @rule:
     * basic_type_def ::=
     *     "type" name=IDENT .
     */
    private function parseBasicTypeDef(EBasicType $_eBasicType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::BASIC_TYPE_DEF, $_eBasicType, "EBasicType", false);

        $stream->expect(Token::IDENT, Keywords::K_TYPE);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eBasicType->setName($_name);

        $this->endRule(Rules::BASIC_TYPE_DEF, $_eBasicType, "EBasicType", false);
    }

    /*
     * @rule:
     * basic_type_element ::=
     *     representation=native_representation_spec ';' .
     */
    private function parseBasicTypeElement(EBasicType $_eBasicType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::BASIC_TYPE_ELEMENT, $_eBasicType, "EBasicType", false);

        $_representation = $this->parseNativeRepresentationSpec();
        if (!is_null($_eBasicType->findInRepresentations($_representation->getName()))) {
            $this->uniquenessError($_representation, "representations", $_representation->getName());
        }
        $_eBasicType->addToRepresentations($_representation);

        $stream->expect(Token::SYMBOL, ';');

        $this->endRule(Rules::BASIC_TYPE_ELEMENT, $_eBasicType, "EBasicType", false);
    }

    /*
     * @rule:
     * native_representation_spec ::=
     *     native_representation_def annotations_list .
     */
    private function parseNativeRepresentationSpec(): ENativeRepresentation
    {
        $stream = $this->getStream();

        $_eNativeRepresentation = $this->createObject(ModelObject::ENativeRepresentation);
        $this->beginRule(Rules::NATIVE_REPRESENTATION_SPEC, $_eNativeRepresentation, "ENativeRepresentation", true);

        $this->parseNativeRepresentationDef($_eNativeRepresentation);

        $this->parseAnnotationsList($_eNativeRepresentation);

        $this->endRule(Rules::NATIVE_REPRESENTATION_SPEC, $_eNativeRepresentation, "ENativeRepresentation", true);

        return $_eNativeRepresentation;
    }

    /*
     * @rule:
     * native_representation_def ::=
     *     "in" name=STRING "as" native_type=STRING [ native_representation_default_value ]
     *         [ native_representation_flags ] [ native_representation_dependencies ] .
     */
    private function parseNativeRepresentationDef(ENativeRepresentation $_eNativeRepresentation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::NATIVE_REPRESENTATION_DEF, $_eNativeRepresentation, "ENativeRepresentation", false);

        $stream->expect(Token::IDENT, Keywords::K_IN);

        $_name = $stream->expect(Token::STRING)->value;
        $_eNativeRepresentation->setName($_name);

        $stream->expect(Token::IDENT, Keywords::K_AS);

        $_nativeType = $stream->expect(Token::STRING)->value;
        $_eNativeRepresentation->setNativeType($_nativeType);

        if ($stream->test(Token::SYMBOL, '=')) {
            $this->parseNativeRepresentationDefaultValue($_eNativeRepresentation);
        }

        if ($stream->test(Token::IDENT, Keywords::K_IS)) {
            $this->parseNativeRepresentationFlags();
        }

        if ($stream->test(Token::IDENT, Keywords::K_REQUIRES)) {
            $this->parseNativeRepresentationDependencies($_eNativeRepresentation);
        }

        $this->endRule(Rules::NATIVE_REPRESENTATION_DEF, $_eNativeRepresentation, "ENativeRepresentation", false);
    }

    /*
     * @rule:
     * native_representation_default_value ::=
     *     '=' default_value=literal_value .
     */
    private function parseNativeRepresentationDefaultValue(ENativeRepresentation $_eNativeRepresentation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::NATIVE_REPRESENTATION_DEFAULT_VALUE, $_eNativeRepresentation, "ENativeRepresentation", false);

        $stream->expect(Token::SYMBOL, '=');

        $_defaultValue = $this->parseLiteralValue();
        $_eNativeRepresentation->setDefaultValue($_defaultValue);

        $this->endRule(Rules::NATIVE_REPRESENTATION_DEFAULT_VALUE, $_eNativeRepresentation, "ENativeRepresentation", false);
    }

    /*
     * @rule:
     * native_representation_flags ::=
     *     "is" ( "aliased" | "reference" ) .
     */
    private function parseNativeRepresentationFlags(): int
    {
        $stream = $this->getStream();

        $_nativeRepresentationFlags = NativeKind::Normal;
        $this->beginRule(Rules::NATIVE_REPRESENTATION_FLAGS, null, "int", false);

        $stream->expect(Token::IDENT, Keywords::K_IS);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_ALIASED:
                    $stream->expect(Token::IDENT, Keywords::K_ALIASED);
                    $_nativeRepresentationFlags = NativeKind::Aliased;
                    break;
                case Keywords::K_REFERENCE:
                    $stream->expect(Token::IDENT, Keywords::K_REFERENCE);
                    $_nativeRepresentationFlags = NativeKind::Reference;
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'aliased' | 'reference'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'aliased' | 'reference'");
        }

        $this->endRule(Rules::NATIVE_REPRESENTATION_FLAGS, null, "int", false);

        return (int)$_nativeRepresentationFlags;
    }

    /*
     * @rule:
     * native_representation_dependencies ::=
     *     "requires" required_url=STRING { ',' required_url=STRING }* .
     */
    private function parseNativeRepresentationDependencies(ENativeRepresentation $_eNativeRepresentation): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::NATIVE_REPRESENTATION_DEPENDENCIES, $_eNativeRepresentation, "ENativeRepresentation", false);

        $stream->expect(Token::IDENT, Keywords::K_REQUIRES);

        $_requiredUrl = $stream->expect(Token::STRING)->value;
        $_eNativeRepresentation->addToRequiredUrls($_requiredUrl);

        while ($stream->test(Token::SYMBOL, ',')) {
            $stream->expect(Token::SYMBOL, ',');

            $_requiredUrl = $stream->expect(Token::STRING)->value;
            $_eNativeRepresentation->addToRequiredUrls($_requiredUrl);
        }

        $this->endRule(Rules::NATIVE_REPRESENTATION_DEPENDENCIES, $_eNativeRepresentation, "ENativeRepresentation", false);
    }

    /*
     * @rule:
     * enum_type_spec ::=
     *     enum_def annotations_list '{' enum_element_list '}' .
     */
    private function parseEnumTypeSpec(): EEnumType
    {
        $stream = $this->getStream();

        $_eEnumType = $this->createObject(ModelObject::EEnumType);
        $this->setCurrentClassifier($_eEnumType);

        $this->beginRule(Rules::ENUM_TYPE_SPEC, $_eEnumType, "EEnumType", true);

        $this->parseEnumDef($_eEnumType);

        $this->parseAnnotationsList($_eEnumType);

        $stream->expect(Token::SYMBOL, '{');

        $this->parseEnumElementList($_eEnumType);

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::ENUM_TYPE_SPEC, $_eEnumType, "EEnumType", true);

        return $_eEnumType;
    }

    /*
     * @rule:
     * enum_def ::=
     *     "enum" name=IDENT .
     */
    private function parseEnumDef(EEnumType $_eEnumType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ENUM_DEF, $_eEnumType, "EEnumType", false);

        $stream->expect(Token::IDENT, Keywords::K_ENUM);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eEnumType->setName($_name);

        $this->endRule(Rules::ENUM_DEF, $_eEnumType, "EEnumType", false);
    }

    /*
     * @rule:
     * enum_element_list ::=
     *     literal=enum_literal_spec { ',' literal=enum_literal_spec }+ [ ',' ] .
     */
    private function parseEnumElementList(EEnumType $_eEnumType): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ENUM_ELEMENT_LIST, $_eEnumType, "EEnumType", false);

        $_literal = $this->parseEnumLiteralSpec();
        if (!is_null($_eEnumType->findInLiterals($_literal->getName()))) {
            $this->uniquenessError($_literal, "literals", $_literal->getName());
        }
        $_eEnumType->addToLiterals($_literal);

        do {
            $stream->expect(Token::SYMBOL, ',');

            $_literal = $this->parseEnumLiteralSpec();
            if (!is_null($_eEnumType->findInLiterals($_literal->getName()))) {
                $this->uniquenessError($_literal, "literals", $_literal->getName());
            }
            $_eEnumType->addToLiterals($_literal);
        } while ($stream->test(Token::SYMBOL, ',') and $stream->test([Token::IDENT, Token::STRING], null, 1));

        if ($stream->test(Token::SYMBOL, ',')) {
            $stream->expect(Token::SYMBOL, ',');
        }

        $this->endRule(Rules::ENUM_ELEMENT_LIST, $_eEnumType, "EEnumType", false);
    }

    /*
     * @rule:
     * enum_literal_spec ::=
     *     enum_literal_element [ index_value ] .
     */
    private function parseEnumLiteralSpec(): EEnumLiteral
    {
        $stream = $this->getStream();

        $_eEnumLiteral = $this->createObject(ModelObject::EEnumLiteral);
        $this->beginRule(Rules::ENUM_LITERAL_SPEC, $_eEnumLiteral, "EEnumLiteral", true);

        $this->parseEnumLiteralElement($_eEnumLiteral);

        if ($stream->test(Token::SYMBOL, '=')) {
            $this->parseIndexValue($_eEnumLiteral);
        }

        $this->endRule(Rules::ENUM_LITERAL_SPEC, $_eEnumLiteral, "EEnumLiteral", true);

        return $_eEnumLiteral;
    }

    /*
     * @rule:
     * enum_literal_element ::=
     *     ( name=IDENT | name=STRING )  [ "as" label=STRING ] .
     */
    private function parseEnumLiteralElement(EEnumLiteral $_eEnumLiteral): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ENUM_LITERAL_ELEMENT, $_eEnumLiteral, "EEnumLiteral", false);

        switch ($stream->current()->type) {
            case Token::IDENT:
                $_name = $stream->expect(Token::IDENT)->value;
                $_eEnumLiteral->setName($_name);
                break;
            case Token::STRING:
                $_name = $stream->expect(Token::STRING)->value;
                $_eEnumLiteral->setName($_name);
                break;
            default:
                $stream->unexpectedToken($stream->current(), "'IDENT' | 'STRING'");
        }

        if ($stream->test(Token::IDENT, Keywords::K_AS)) {
            $stream->expect(Token::IDENT, Keywords::K_AS);

            $_label = $stream->expect(Token::STRING)->value;
            $_eEnumLiteral->setLabel($_label);
        }

        $this->endRule(Rules::ENUM_LITERAL_ELEMENT, $_eEnumLiteral, "EEnumLiteral", false);
    }

    /*
     * @rule:
     * index_value ::=
     *     '=' value=INTEGER .
     */
    private function parseIndexValue(EEnumLiteral $_eEnumLiteral): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INDEX_VALUE, $_eEnumLiteral, "EEnumLiteral", false);

        $stream->expect(Token::SYMBOL, '=');

        $_value = $stream->expect(Token::INTEGER)->value;
        $_eEnumLiteral->setValue($_value);

        $this->endRule(Rules::INDEX_VALUE, $_eEnumLiteral, "EEnumLiteral", false);
    }

    /*
     * @rule:
     * attribute_init ::=
     *     name=IDENT '=' expression=attribute_expression .
     */
    private function parseAttributeInit(): EAttributeInit
    {
        $stream = $this->getStream();

        $_eAttributeInit = $this->createObject(ModelObject::EAttributeInit);
        $this->beginRule(Rules::ATTRIBUTE_INIT, $_eAttributeInit, "EAttributeInit", true);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eAttributeInit->setName($_name);

        $stream->expect(Token::SYMBOL, '=');

        $_expression = $this->parseAttributeExpression();
        $_eAttributeInit->setExpression($_expression);

        $this->endRule(Rules::ATTRIBUTE_INIT, $_eAttributeInit, "EAttributeInit", true);

        return $_eAttributeInit;
    }

    /*
     * @rule:
     * attribute_inline_value ::=
     *     '=' expression=attribute_inline_expression .
     */
    private function parseAttributeInlineValue(): EAttributeValue
    {
        $stream = $this->getStream();

        $_eAttributeValue = $this->createObject(ModelObject::EAttributeValue);
        $this->beginRule(Rules::ATTRIBUTE_INLINE_VALUE, $_eAttributeValue, "EAttributeValue", true);

        $stream->expect(Token::SYMBOL, '=');

        $_expression = $this->parseAttributeInlineExpression();
        $_eAttributeValue->setExpression($_expression);

        $this->endRule(Rules::ATTRIBUTE_INLINE_VALUE, $_eAttributeValue, "EAttributeValue", true);

        return $_eAttributeValue;
    }

    /*
     * @rule:
     * attribute_expression ::=
     *     e_attribute_expression=literal_value
     *     | e_attribute_expression=type_expression_value
     *     | e_attribute_expression=record_value
     *     | e_attribute_expression=attribute_list_value .
     */
    private function parseAttributeExpression(): EAttributeExpression
    {
        $stream = $this->getStream();

        $_eAttributeExpression = null;
        $this->beginRule(Rules::ATTRIBUTE_EXPRESSION, $_eAttributeExpression, "EAttributeExpression", false);

        switch ($stream->current()->type) {
            case Token::IDENT:
            case Token::INTEGER:
            case Token::DECIMAL:
            case Token::STRING:
                $_eAttributeExpression = $this->parseLiteralValue();
                break;
            case Token::SYMBOL:
                switch ($stream->current()->value) {
                    case '@':
                        $_eAttributeExpression = $this->parseTypeExpressionValue();
                        break;
                    case '{':
                        $_eAttributeExpression = $this->parseRecordValue();
                        break;
                    case '[':
                        $_eAttributeExpression = $this->parseAttributeListValue();
                        break;
                    default:
                        $stream->unexpectedToken($stream->current(), "'IDENT' | 'INTEGER' | 'DECIMAL' | 'STRING' | '@' | '{' | '['");
                }
                break;
            default:
                $stream->unexpectedToken($stream->current(), "'IDENT' | 'INTEGER' | 'DECIMAL' | 'STRING' | '@' | '{' | '['");
        }

        $this->endRule(Rules::ATTRIBUTE_EXPRESSION, $_eAttributeExpression, "EAttributeExpression", false);

        return $_eAttributeExpression;
    }

    /*
     * @rule:
     * attribute_inline_expression ::=
     *     e_attribute_inline_value=literal_value
     *     | e_attribute_inline_value=type_expression_value .
     */
    private function parseAttributeInlineExpression(): EAttributeInlineValue
    {
        $stream = $this->getStream();

        $_eAttributeInlineValue = null;
        $this->beginRule(Rules::ATTRIBUTE_INLINE_EXPRESSION, $_eAttributeInlineValue, "EAttributeInlineValue", false);

        switch ($stream->current()->type) {
            case Token::IDENT:
            case Token::INTEGER:
            case Token::DECIMAL:
            case Token::STRING:
                $_eAttributeInlineValue = $this->parseLiteralValue();
                break;
            case Token::SYMBOL:
                if ($stream->test(Token::SYMBOL, '@')) {
                    $_eAttributeInlineValue = $this->parseTypeExpressionValue();
                } else {
                    $stream->unexpectedToken($stream->current(), "'IDENT' | 'INTEGER' | 'DECIMAL' | 'STRING' | '@'");
                }
                break;
            default:
                $stream->unexpectedToken($stream->current(), "'IDENT' | 'INTEGER' | 'DECIMAL' | 'STRING' | '@'");
        }

        $this->endRule(Rules::ATTRIBUTE_INLINE_EXPRESSION, $_eAttributeInlineValue, "EAttributeInlineValue", false);

        return $_eAttributeInlineValue;
    }

    /*
     * @rule:
     * literal_value ::=
     *     identifier_literal_value
     *     | integer_literal_value
     *     | decimal_literal_value
     *     | string_literal_value .
     */
    private function parseLiteralValue(): ELiteralValue
    {
        $stream = $this->getStream();

        $_eLiteralValue = $this->createObject(ModelObject::ELiteralValue);
        $this->beginRule(Rules::LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", true);

        switch ($stream->current()->type) {
            case Token::IDENT:
                $this->parseIdentifierLiteralValue($_eLiteralValue);
                break;
            case Token::INTEGER:
                $this->parseIntegerLiteralValue($_eLiteralValue);
                break;
            case Token::DECIMAL:
                $this->parseDecimalLiteralValue($_eLiteralValue);
                break;
            case Token::STRING:
                $this->parseStringLiteralValue($_eLiteralValue);
                break;
            default:
                $stream->unexpectedToken($stream->current(), "'IDENT' | 'INTEGER' | 'DECIMAL' | 'STRING'");
        }

        $this->endRule(Rules::LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", true);

        return $_eLiteralValue;
    }

    /*
     * @rule:
     * identifier_literal_value ::=
     *     literal_value=IDENT .
     */
    private function parseIdentifierLiteralValue(ELiteralValue $_eLiteralValue): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::IDENTIFIER_LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", false);

        $_literalValue = $stream->expect(Token::IDENT)->value;
        $_eLiteralValue->setLiteralValue($_literalValue);

        $this->endRule(Rules::IDENTIFIER_LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", false);
    }

    /*
     * @rule:
     * integer_literal_value ::=
     *     literal_value=INTEGER .
     */
    private function parseIntegerLiteralValue(ELiteralValue $_eLiteralValue): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::INTEGER_LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", false);

        $_literalValue = $stream->expect(Token::INTEGER)->value;
        $_eLiteralValue->setLiteralValue($_literalValue);

        $this->endRule(Rules::INTEGER_LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", false);
    }

    /*
     * @rule:
     * decimal_literal_value ::=
     *     literal_value=DECIMAL .
     */
    private function parseDecimalLiteralValue(ELiteralValue $_eLiteralValue): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::DECIMAL_LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", false);

        $_literalValue = $stream->expect(Token::DECIMAL)->value;
        $_eLiteralValue->setLiteralValue($_literalValue);

        $this->endRule(Rules::DECIMAL_LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", false);
    }

    /*
     * @rule:
     * string_literal_value ::=
     *     literal_value=STRING .
     */
    private function parseStringLiteralValue(ELiteralValue $_eLiteralValue): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::STRING_LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", false);

        $_literalValue = $stream->expect(Token::STRING)->value;
        $_eLiteralValue->setLiteralValue($_literalValue);

        $this->endRule(Rules::STRING_LITERAL_VALUE, $_eLiteralValue, "ELiteralValue", false);
    }

    /*
     * @rule:
     * type_expression_value ::=
     *     '@' type=type_reference .
     */
    private function parseTypeExpressionValue(): ETypeExpressionValue
    {
        $stream = $this->getStream();

        $_eTypeExpressionValue = $this->createObject(ModelObject::ETypeExpressionValue);
        $this->beginRule(Rules::TYPE_EXPRESSION_VALUE, $_eTypeExpressionValue, "ETypeExpressionValue", true);

        $stream->expect(Token::SYMBOL, '@');

        $_type = $this->parseTypeReference();
        $_eTypeExpressionValue->setType($_type);

        $this->endRule(Rules::TYPE_EXPRESSION_VALUE, $_eTypeExpressionValue, "ETypeExpressionValue", true);

        return $_eTypeExpressionValue;
    }

    /*
     * @rule:
     * record_value ::=
     *     '{' attribute_init=attribute_init { ',' attribute_init=attribute_init }* '}' .
     */
    private function parseRecordValue(): ERecordValue
    {
        $stream = $this->getStream();

        $_eRecordValue = $this->createObject(ModelObject::ERecordValue);
        $this->beginRule(Rules::RECORD_VALUE, $_eRecordValue, "ERecordValue", true);

        $stream->expect(Token::SYMBOL, '{');

        $_attributeInit = $this->parseAttributeInit();
        if (!is_null($_eRecordValue->findInAttributeInits($_attributeInit->getName()))) {
            $this->uniquenessError($_attributeInit, "attributeInits", $_attributeInit->getName());
        }
        $_eRecordValue->addToAttributeInits($_attributeInit);

        while ($stream->test(Token::SYMBOL, ',')) {
            $stream->expect(Token::SYMBOL, ',');

            $_attributeInit = $this->parseAttributeInit();
            if (!is_null($_eRecordValue->findInAttributeInits($_attributeInit->getName()))) {
                $this->uniquenessError($_attributeInit, "attributeInits", $_attributeInit->getName());
            }
            $_eRecordValue->addToAttributeInits($_attributeInit);
        }

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::RECORD_VALUE, $_eRecordValue, "ERecordValue", true);

        return $_eRecordValue;
    }

    /*
     * @rule:
     * attribute_list_value ::=
     *     '[' value=literal_value { ',' value=literal_value }* ']'
     *     | '[' value=record_value { ',' value=record_value }* ']' .
     */
    private function parseAttributeListValue(): EAttributeListValue
    {
        $stream = $this->getStream();

        $_eAttributeListValue = $this->createObject(ModelObject::EAttributeListValue);
        $this->beginRule(Rules::ATTRIBUTE_LIST_VALUE, $_eAttributeListValue, "EAttributeListValue", true);

        if ($stream->test(Token::SYMBOL, '[')) {
            switch ($stream->look(1)->type) {
                case Token::IDENT:
                case Token::INTEGER:
                case Token::DECIMAL:
                case Token::STRING:
                    $stream->expect(Token::SYMBOL, '[');

                    $_value = $this->parseLiteralValue();
                    $_eAttributeListValue->addToValues($_value);

                    while ($stream->test(Token::SYMBOL, ',')) {
                        $stream->expect(Token::SYMBOL, ',');

                        $_value = $this->parseLiteralValue();
                        $_eAttributeListValue->addToValues($_value);
                    }

                    $stream->expect(Token::SYMBOL, ']');
                    break;
                case Token::SYMBOL:
                    if ($stream->test(Token::SYMBOL, '{', 1)) {
                        $stream->expect(Token::SYMBOL, '[');

                        $_value = $this->parseRecordValue();
                        $_eAttributeListValue->addToValues($_value);

                        while ($stream->test(Token::SYMBOL, ',')) {
                            $stream->expect(Token::SYMBOL, ',');

                            $_value = $this->parseRecordValue();
                            $_eAttributeListValue->addToValues($_value);
                        }

                        $stream->expect(Token::SYMBOL, ']');
                    } else {
                        $stream->unexpectedToken($stream->look(1), "'IDENT' | 'INTEGER' | 'DECIMAL' | 'STRING' | '{'");
                    }
                    break;
                default:
                    $stream->unexpectedToken($stream->look(1), "'IDENT' | 'INTEGER' | 'DECIMAL' | 'STRING' | '{'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'['");
        }

        $this->endRule(Rules::ATTRIBUTE_LIST_VALUE, $_eAttributeListValue, "EAttributeListValue", true);

        return $_eAttributeListValue;
    }

    /*
     * @rule:
     * reference_init ::=
     *     name=IDENT '<-' expression=reference_expression .
     */
    private function parseReferenceInit(): EReferenceInit
    {
        $stream = $this->getStream();

        $_eReferenceInit = $this->createObject(ModelObject::EReferenceInit);
        $this->beginRule(Rules::REFERENCE_INIT, $_eReferenceInit, "EReferenceInit", true);

        $_name = $stream->expect(Token::IDENT)->value;
        $_eReferenceInit->setName($_name);

        $stream->expect(Token::SYMBOL, '<-');

        $_expression = $this->parseReferenceExpression();
        $_eReferenceInit->setExpression($_expression);

        $this->endRule(Rules::REFERENCE_INIT, $_eReferenceInit, "EReferenceInit", true);

        return $_eReferenceInit;
    }

    /*
     * @rule:
     * reference_inline_value ::=
     *     '<-' expression=inline_reference_expression .
     */
    private function parseReferenceInlineValue(): EReferenceValue
    {
        $stream = $this->getStream();

        $_eReferenceValue = $this->createObject(ModelObject::EReferenceValue);
        $this->beginRule(Rules::REFERENCE_INLINE_VALUE, $_eReferenceValue, "EReferenceValue", true);

        $stream->expect(Token::SYMBOL, '<-');

        $_expression = $this->parseInlineReferenceExpression();
        $_eReferenceValue->setExpression($_expression);

        $this->endRule(Rules::REFERENCE_INLINE_VALUE, $_eReferenceValue, "EReferenceValue", true);

        return $_eReferenceValue;
    }

    /*
     * @rule:
     * reference_expression ::=
     *     e_reference_expression=object_value
     *     | e_reference_expression=reference_list_value .
     */
    private function parseReferenceExpression(): EReferenceExpression
    {
        $stream = $this->getStream();

        $_eReferenceExpression = null;
        $this->beginRule(Rules::REFERENCE_EXPRESSION, $_eReferenceExpression, "EReferenceExpression", false);

        switch ($stream->current()->type) {
            case Token::IDENT:
                $_eReferenceExpression = $this->parseObjectValue();
                break;
            case Token::SYMBOL:
                if ($stream->test(Token::SYMBOL, '[')) {
                    $_eReferenceExpression = $this->parseReferenceListValue();
                } else {
                    $stream->unexpectedToken($stream->current(), "'IDENT' | '['");
                }
                break;
            default:
                $stream->unexpectedToken($stream->current(), "'IDENT' | '['");
        }

        $this->endRule(Rules::REFERENCE_EXPRESSION, $_eReferenceExpression, "EReferenceExpression", false);

        return $_eReferenceExpression;
    }

    /*
     * @rule:
     * inline_reference_expression ::=
     *     e_reference_expression=class_value .
     */
    private function parseInlineReferenceExpression(): EReferenceExpression
    {
        $stream = $this->getStream();

        $_eReferenceExpression = null;
        $this->beginRule(Rules::INLINE_REFERENCE_EXPRESSION, $_eReferenceExpression, "EReferenceExpression", false);

        $_eReferenceExpression = $this->parseClassValue();

        $this->endRule(Rules::INLINE_REFERENCE_EXPRESSION, $_eReferenceExpression, "EReferenceExpression", false);

        return $_eReferenceExpression;
    }

    /*
     * @rule:
     * class_value ::=
     *     type=type_reference .
     */
    private function parseClassValue(): EClassValue
    {
        $stream = $this->getStream();

        $_eClassValue = $this->createObject(ModelObject::EClassValue);
        $this->beginRule(Rules::CLASS_VALUE, $_eClassValue, "EClassValue", true);

        $_type = $this->parseTypeReference();
        $_eClassValue->setType($_type);

        $this->endRule(Rules::CLASS_VALUE, $_eClassValue, "EClassValue", true);

        return $_eClassValue;
    }

    /*
     * @rule:
     * object_value ::=
     *     type=type_reference '{' [ object_init { ',' object_init }* ] '}' .
     */
    private function parseObjectValue(): EObjectValue
    {
        $stream = $this->getStream();

        $_eObjectValue = $this->createObject(ModelObject::EObjectValue);
        $this->beginRule(Rules::OBJECT_VALUE, $_eObjectValue, "EObjectValue", true);

        $_type = $this->parseTypeReference();
        $_eObjectValue->setType($_type);

        $stream->expect(Token::SYMBOL, '{');

        if ($stream->test(Token::IDENT)) {
            $this->parseObjectInit($_eObjectValue);

            while ($stream->test(Token::SYMBOL, ',')) {
                $stream->expect(Token::SYMBOL, ',');

                $this->parseObjectInit($_eObjectValue);
            }
        }

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::OBJECT_VALUE, $_eObjectValue, "EObjectValue", true);

        return $_eObjectValue;
    }

    /*
     * @rule:
     * object_init ::=
     *     attribute_init=attribute_init
     *     | reference_init=reference_init .
     */
    private function parseObjectInit(EObjectValue $_eObjectValue): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::OBJECT_INIT, $_eObjectValue, "EObjectValue", false);

        if ($stream->test(Token::IDENT)) {
            if ($stream->test(Token::SYMBOL, null, 1)) {
                switch ($stream->look(1)->value) {
                    case '=':
                        $_attributeInit = $this->parseAttributeInit();
                        if (!is_null($_eObjectValue->findInAttributeInits($_attributeInit->getName()))) {
                            $this->uniquenessError($_attributeInit, "attributeInits", $_attributeInit->getName());
                        }
                        $_eObjectValue->addToAttributeInits($_attributeInit);
                        break;
                    case '<-':
                        $_referenceInit = $this->parseReferenceInit();
                        if (!is_null($_eObjectValue->findInReferenceInits($_referenceInit->getName()))) {
                            $this->uniquenessError($_referenceInit, "referenceInits", $_referenceInit->getName());
                        }
                        $_eObjectValue->addToReferenceInits($_referenceInit);
                        break;
                    default:
                        $stream->unexpectedToken($stream->look(1), "'=' | '<-'");
                }
            } else {
                $stream->unexpectedToken($stream->look(1), "'=' | '<-'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'IDENT'");
        }

        $this->endRule(Rules::OBJECT_INIT, $_eObjectValue, "EObjectValue", false);
    }

    /*
     * @rule:
     * reference_list_value ::=
     *     '[' value=object_value { ',' value=object_value }* ']' .
     */
    private function parseReferenceListValue(): EReferenceListValue
    {
        $stream = $this->getStream();

        $_eReferenceListValue = $this->createObject(ModelObject::EReferenceListValue);
        $this->beginRule(Rules::REFERENCE_LIST_VALUE, $_eReferenceListValue, "EReferenceListValue", true);

        $stream->expect(Token::SYMBOL, '[');

        $_value = $this->parseObjectValue();
        $_eReferenceListValue->addToValues($_value);

        while ($stream->test(Token::SYMBOL, ',')) {
            $stream->expect(Token::SYMBOL, ',');

            $_value = $this->parseObjectValue();
            $_eReferenceListValue->addToValues($_value);
        }

        $stream->expect(Token::SYMBOL, ']');

        $this->endRule(Rules::REFERENCE_LIST_VALUE, $_eReferenceListValue, "EReferenceListValue", true);

        return $_eReferenceListValue;
    }

    /*
     * @rule:
     * parameter_inline_value ::=
     *     '=' expression=literal_value .
     */
    private function parseParameterInlineValue(): EParameterValue
    {
        $stream = $this->getStream();

        $_eParameterValue = $this->createObject(ModelObject::EParameterValue);
        $this->beginRule(Rules::PARAMETER_INLINE_VALUE, $_eParameterValue, "EParameterValue", true);

        $stream->expect(Token::SYMBOL, '=');

        $_expression = $this->parseLiteralValue();
        $_eParameterValue->setExpression($_expression);

        $this->endRule(Rules::PARAMETER_INLINE_VALUE, $_eParameterValue, "EParameterValue", true);

        return $_eParameterValue;
    }

    /*
     * @rule:
     * annotations_list ::=
     *     { annotation=annotation_spec }* .
     */
    private function parseAnnotationsList(EModelElement $_eModelElement): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ANNOTATIONS_LIST, $_eModelElement, "EModelElement", false);

        while ($stream->test(Token::IDENT, Keywords::K_WITH)) {
            $_annotation = $this->parseAnnotationSpec();
            if (!is_null($_eModelElement->findInAnnotations($_annotation->getName()))) {
                $this->uniquenessError($_annotation, "annotations", $_annotation->getName());
            }
            $_eModelElement->addToAnnotations($_annotation);
        }

        $this->endRule(Rules::ANNOTATIONS_LIST, $_eModelElement, "EModelElement", false);
    }

    /*
     * @rule:
     * annotation_spec ::=
     *     "with" ( name=IDENT "details" detail=detail_spec { ',' detail=detail_spec }*
     *              | name=IDENT '::' detail=detail_spec ) .
     */
    private function parseAnnotationSpec(): EAnnotation
    {
        $stream = $this->getStream();

        $_eAnnotation = $this->createObject(ModelObject::EAnnotation);
        $this->beginRule(Rules::ANNOTATION_SPEC, $_eAnnotation, "EAnnotation", true);

        $stream->expect(Token::IDENT, Keywords::K_WITH);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->look(1)->type) {
                case Token::IDENT:
                    if ($stream->test(Token::IDENT, Keywords::K_DETAILS, 1)) {
                        $_name = $stream->expect(Token::IDENT)->value;
                        $_eAnnotation->setName($_name);

                        $stream->expect(Token::IDENT, Keywords::K_DETAILS);

                        $_detail = $this->parseDetailSpec();
                        if (!is_null($_eAnnotation->findInDetails($_detail->getKey()))) {
                            $this->uniquenessError($_detail, "details", $_detail->getKey());
                        }
                        $_eAnnotation->addToDetails($_detail);

                        while ($stream->test(Token::SYMBOL, ',')) {
                            $stream->expect(Token::SYMBOL, ',');

                            $_detail = $this->parseDetailSpec();
                            if (!is_null($_eAnnotation->findInDetails($_detail->getKey()))) {
                                $this->uniquenessError($_detail, "details", $_detail->getKey());
                            }
                            $_eAnnotation->addToDetails($_detail);
                        }
                    } else {
                        $stream->unexpectedToken($stream->look(1), "'details' | '::'");
                    }
                    break;
                case Token::SYMBOL:
                    if ($stream->test(Token::SYMBOL, '::', 1)) {
                        $_name = $stream->expect(Token::IDENT)->value;
                        $_eAnnotation->setName($_name);

                        $stream->expect(Token::SYMBOL, '::');

                        $_detail = $this->parseDetailSpec();
                        if (!is_null($_eAnnotation->findInDetails($_detail->getKey()))) {
                            $this->uniquenessError($_detail, "details", $_detail->getKey());
                        }
                        $_eAnnotation->addToDetails($_detail);
                    } else {
                        $stream->unexpectedToken($stream->look(1), "'details' | '::'");
                    }
                    break;
                default:
                    $stream->unexpectedToken($stream->look(1), "'details' | '::'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'IDENT'");
        }

        $this->endRule(Rules::ANNOTATION_SPEC, $_eAnnotation, "EAnnotation", true);

        return $_eAnnotation;
    }

    /*
     * @rule:
     * detail_spec ::=
     *     key=IDENT '=' ( value=STRING | value=IDENT ) .
     */
    private function parseDetailSpec(): EDetail
    {
        $stream = $this->getStream();

        $_eDetail = $this->createObject(ModelObject::EDetail);
        $this->beginRule(Rules::DETAIL_SPEC, $_eDetail, "EDetail", true);

        $_key = $stream->expect(Token::IDENT)->value;
        $_eDetail->setKey($_key);

        $stream->expect(Token::SYMBOL, '=');

        switch ($stream->current()->type) {
            case Token::STRING:
                $_value = $stream->expect(Token::STRING)->value;
                $_eDetail->setValue($_value);
                break;
            case Token::IDENT:
                $_value = $stream->expect(Token::IDENT)->value;
                $_eDetail->setValue($_value);
                break;
            default:
                $stream->unexpectedToken($stream->current(), "'STRING' | 'IDENT'");
        }

        $this->endRule(Rules::DETAIL_SPEC, $_eDetail, "EDetail", true);

        return $_eDetail;
    }

    /*
     * @rule:
     * cardinality_spec ::=
     *     element_cardinality=single_spec
     *     | element_cardinality=multiple_spec .
     */
    private function parseCardinalitySpec(): ElementCardinality
    {
        $stream = $this->getStream();

        $_elementCardinality = null;
        $this->beginRule(Rules::CARDINALITY_SPEC, $_elementCardinality, "ElementCardinality", false);

        if ($stream->test(Token::SYMBOL, ['?', '[', '{'])) {
            if ($stream->test(Token::SYMBOL)) {
                switch ($stream->current()->value) {
                    case '?':
                        $_elementCardinality = $this->parseSingleSpec();
                        break;
                    case '[':
                    case '{':
                        $_elementCardinality = $this->parseMultipleSpec();
                        break;
                }
            }
        }

        $this->endRule(Rules::CARDINALITY_SPEC, $_elementCardinality, "ElementCardinality", false);

        return $_elementCardinality;
    }

    /*
     * @rule:
     * single_spec ::=
     *     [ required=is_required ] .
     */
    private function parseSingleSpec(): SingleCardinality
    {
        $stream = $this->getStream();

        $_singleCardinality = $this->createObject(ModelObject::SingleCardinality);
        $this->beginRule(Rules::SINGLE_SPEC, $_singleCardinality, "SingleCardinality", true);

        if ($stream->test(Token::SYMBOL, '?')) {
            $_required = $this->parseIsRequired();
            $_singleCardinality->setRequired($_required);
        }

        $this->endRule(Rules::SINGLE_SPEC, $_singleCardinality, "SingleCardinality", true);

        return $_singleCardinality;
    }

    /*
     * @rule:
     * is_required ::=
     *     '?' .
     */
    private function parseIsRequired(): bool
    {
        $stream = $this->getStream();

        $_isRequired = false;
        $this->beginRule(Rules::IS_REQUIRED, null, "bool", false);

        $stream->expect(Token::SYMBOL, '?');

        $this->endRule(Rules::IS_REQUIRED, null, "bool", false);

        return (bool)$_isRequired;
    }

    /*
     * @rule:
     * multiple_spec ::=
     *     element_cardinality=array_spec
     *     | element_cardinality=map_spec .
     */
    private function parseMultipleSpec(): ElementCardinality
    {
        $stream = $this->getStream();

        $_elementCardinality = null;
        $this->beginRule(Rules::MULTIPLE_SPEC, $_elementCardinality, "ElementCardinality", false);

        if ($stream->test(Token::SYMBOL)) {
            switch ($stream->current()->value) {
                case '[':
                    $_elementCardinality = $this->parseArraySpec();
                    break;
                case '{':
                    $_elementCardinality = $this->parseMapSpec();
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'[' | '{'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'[' | '{'");
        }

        $this->endRule(Rules::MULTIPLE_SPEC, $_elementCardinality, "ElementCardinality", false);

        return $_elementCardinality;
    }

    /*
     * @rule:
     * array_spec ::=
     *     '[' [ range_spec ] ']' .
     */
    private function parseArraySpec(): ArrayCardinality
    {
        $stream = $this->getStream();

        $_arrayCardinality = $this->createObject(ModelObject::ArrayCardinality);
        $this->beginRule(Rules::ARRAY_SPEC, $_arrayCardinality, "ArrayCardinality", true);

        $stream->expect(Token::SYMBOL, '[');

        if ((($stream->test(Token::INTEGER)) or
        ($stream->test(Token::SYMBOL, '..')))) {
            $this->parseRangeSpec($_arrayCardinality);
        }

        $stream->expect(Token::SYMBOL, ']');

        $this->endRule(Rules::ARRAY_SPEC, $_arrayCardinality, "ArrayCardinality", true);

        return $_arrayCardinality;
    }

    /*
     * @rule:
     * range_spec ::=
     *     [ min=INTEGER ] '..' [ max=INTEGER ] .
     */
    private function parseRangeSpec(ArrayCardinality $_arrayCardinality): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::RANGE_SPEC, $_arrayCardinality, "ArrayCardinality", false);

        if ($stream->test(Token::INTEGER)) {
            $_min = $stream->expect(Token::INTEGER)->value;
            $_arrayCardinality->setMin($_min);
        }

        $stream->expect(Token::SYMBOL, '..');

        if ($stream->test(Token::INTEGER)) {
            $_max = $stream->expect(Token::INTEGER)->value;
            $_arrayCardinality->setMax($_max);
        }

        $this->endRule(Rules::RANGE_SPEC, $_arrayCardinality, "ArrayCardinality", false);
    }

    /*
     * @rule:
     * map_spec ::=
     *     '{' [ used_index=IDENT ] '}' .
     */
    private function parseMapSpec(): MapCardinality
    {
        $stream = $this->getStream();

        $_mapCardinality = $this->createObject(ModelObject::MapCardinality);
        $this->beginRule(Rules::MAP_SPEC, $_mapCardinality, "MapCardinality", true);

        $stream->expect(Token::SYMBOL, '{');

        if ($stream->test(Token::IDENT)) {
            $_usedIndex = $stream->expect(Token::IDENT)->value;
            $_mapCardinality->setUsedIndex($_usedIndex);
        }

        $stream->expect(Token::SYMBOL, '}');

        $this->endRule(Rules::MAP_SPEC, $_mapCardinality, "MapCardinality", true);

        return $_mapCardinality;
    }

    /*
     * @rule:
     * element_type ::=
     *     type=type_reference [ cardinality=cardinality_spec ] .
     */
    private function parseElementType(ETypedElement $_eTypedElement): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ELEMENT_TYPE, $_eTypedElement, "ETypedElement", false);

        $_type = $this->parseTypeReference();
        $_eTypedElement->setType($_type);

        if ($stream->test(Token::SYMBOL, ['?', '[', '{'])) {
            $_cardinality = $this->parseCardinalitySpec();
            $_eTypedElement->setCardinality($_cardinality);
        }

        $this->endRule(Rules::ELEMENT_TYPE, $_eTypedElement, "ETypedElement", false);
    }

    /*
     * @rule:
     * type_reference ::=
     *     element_reference .
     */
    private function parseTypeReference(): ETypeReference
    {
        $stream = $this->getStream();

        $_eTypeReference = $this->createObject(ModelObject::ETypeReference);
        $this->beginRule(Rules::TYPE_REFERENCE, $_eTypeReference, "ETypeReference", true);

        $this->parseElementReference($_eTypeReference);

        $this->endRule(Rules::TYPE_REFERENCE, $_eTypeReference, "ETypeReference", true);

        return $_eTypeReference;
    }

    /*
     * @rule:
     * element_reference ::=
     *     [ package_alias=IDENT '::' ] name=IDENT .
     */
    private function parseElementReference(EElementReference $_eElementReference): void
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::ELEMENT_REFERENCE, $_eElementReference, "EElementReference", false);

        if ($stream->test(Token::IDENT) and $stream->test(Token::SYMBOL, '::', 1)) {
            $_packageAlias = $stream->expect(Token::IDENT)->value;
            $_eElementReference->setPackageAlias($_packageAlias);

            $stream->expect(Token::SYMBOL, '::');
        }

        $_name = $stream->expect(Token::IDENT)->value;
        $_eElementReference->setName($_name);

        $this->endRule(Rules::ELEMENT_REFERENCE, $_eElementReference, "EElementReference", false);
    }

    /*
     * @rule:
     * visibility_kind ::=
     *     "internal"
     *     | "public"
     *     | "protected"
     *     | "private" .
     */
    private function parseVisibilityKind(): int
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::VISIBILITY_KIND, null, "int", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_INTERNAL:
                    $stream->expect(Token::IDENT, Keywords::K_INTERNAL);
                    $_visibilityKind = Visibility::Internal;
                    break;
                case Keywords::K_PUBLIC:
                    $stream->expect(Token::IDENT, Keywords::K_PUBLIC);
                    $_visibilityKind = Visibility::Public;
                    break;
                case Keywords::K_PROTECTED:
                    $stream->expect(Token::IDENT, Keywords::K_PROTECTED);
                    $_visibilityKind = Visibility::Protected;
                    break;
                case Keywords::K_PRIVATE:
                    $stream->expect(Token::IDENT, Keywords::K_PRIVATE);
                    $_visibilityKind = Visibility::Private;
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'internal' | 'public' | 'protected' | 'private'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'internal' | 'public' | 'protected' | 'private'");
        }

        $this->endRule(Rules::VISIBILITY_KIND, null, "int", false);

        return (int)$_visibilityKind;
    }

    /*
     * @rule:
     * is_abstract ::=
     *     "abstract" .
     */
    private function parseIsAbstract(): bool
    {
        $stream = $this->getStream();

        $_isAbstract = true;
        $this->beginRule(Rules::IS_ABSTRACT, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_ABSTRACT);

        $this->endRule(Rules::IS_ABSTRACT, null, "bool", false);

        return (bool)$_isAbstract;
    }

    /*
     * @rule:
     * is_final ::=
     *     "final" .
     */
    private function parseIsFinal(): bool
    {
        $stream = $this->getStream();

        $_isFinal = true;
        $this->beginRule(Rules::IS_FINAL, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_FINAL);

        $this->endRule(Rules::IS_FINAL, null, "bool", false);

        return (bool)$_isFinal;
    }

    /*
     * @rule:
     * is_transient ::=
     *     "transient" .
     */
    private function parseIsTransient(): bool
    {
        $stream = $this->getStream();

        $_isTransient = true;
        $this->beginRule(Rules::IS_TRANSIENT, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_TRANSIENT);

        $this->endRule(Rules::IS_TRANSIENT, null, "bool", false);

        return (bool)$_isTransient;
    }

    /*
     * @rule:
     * is_singleton ::=
     *     "singleton" .
     */
    private function parseIsSingleton(): bool
    {
        $stream = $this->getStream();

        $_isSingleton = true;
        $this->beginRule(Rules::IS_SINGLETON, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_SINGLETON);

        $this->endRule(Rules::IS_SINGLETON, null, "bool", false);

        return (bool)$_isSingleton;
    }

    /*
     * @rule:
     * is_derived ::=
     *     "derived" .
     */
    private function parseIsDerived(): bool
    {
        $stream = $this->getStream();

        $_isDerived = true;
        $this->beginRule(Rules::IS_DERIVED, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_DERIVED);

        $this->endRule(Rules::IS_DERIVED, null, "bool", false);

        return (bool)$_isDerived;
    }

    /*
     * @rule:
     * is_refinement ::=
     *     "refines" .
     */
    private function parseIsRefinement(): bool
    {
        $stream = $this->getStream();

        $_isRefinement = true;
        $this->beginRule(Rules::IS_REFINEMENT, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_REFINES);

        $this->endRule(Rules::IS_REFINEMENT, null, "bool", false);

        return (bool)$_isRefinement;
    }

    /*
     * @rule:
     * is_alias ::=
     *     "alias" .
     */
    private function parseIsAlias(): bool
    {
        $stream = $this->getStream();

        $_isAlias = true;
        $this->beginRule(Rules::IS_ALIAS, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_ALIAS);

        $this->endRule(Rules::IS_ALIAS, null, "bool", false);

        return (bool)$_isAlias;
    }

    /*
     * @rule:
     * is_static ::=
     *     "static" .
     */
    private function parseIsStatic(): bool
    {
        $stream = $this->getStream();

        $_isStatic = true;
        $this->beginRule(Rules::IS_STATIC, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_STATIC);

        $this->endRule(Rules::IS_STATIC, null, "bool", false);

        return (bool)$_isStatic;
    }

    /*
     * @rule:
     * is_virtual ::=
     *     "virtual" .
     */
    private function parseIsVirtual(): bool
    {
        $stream = $this->getStream();

        $_isVirtual = true;
        $this->beginRule(Rules::IS_VIRTUAL, null, "bool", false);

        $stream->expect(Token::IDENT, Keywords::K_VIRTUAL);

        $this->endRule(Rules::IS_VIRTUAL, null, "bool", false);

        return (bool)$_isVirtual;
    }

    /*
     * @rule:
     * permission_spec ::=
     *     "readonly"
     *     | "writeonly" .
     */
    private function parsePermissionSpec(): int
    {
        $stream = $this->getStream();

        $this->beginRule(Rules::PERMISSION_SPEC, null, "int", false);

        if ($stream->test(Token::IDENT)) {
            switch ($stream->current()->value) {
                case Keywords::K_READONLY:
                    $stream->expect(Token::IDENT, Keywords::K_READONLY);
                    $_permissionSpec = Permission::ReadOnly;
                    break;
                case Keywords::K_WRITEONLY:
                    $stream->expect(Token::IDENT, Keywords::K_WRITEONLY);
                    $_permissionSpec = Permission::WriteOnly;
                    break;
                default:
                    $stream->unexpectedToken($stream->current(), "'readonly' | 'writeonly'");
            }
        } else {
            $stream->unexpectedToken($stream->current(), "'readonly' | 'writeonly'");
        }

        $this->endRule(Rules::PERMISSION_SPEC, null, "int", false);

        return (int)$_permissionSpec;
    }

}

