# Pending: reverted commit `1ea29e8` (ECore-based model)

Commit `1ea29e8b5d61c9682c038282d281ee70498f0f90` ("ültimas modificaciones en el
modelo autoconstruido", 2026-12-21) was reverted by `c4ac9b9` during the migration
to GitHub, because it left the tool unable to parse any CDML file:

* The regenerated `src/Model` classes extend `Ssaezba\ParserSupport\ParserNode`
  but expect it to be based on `\Ssaezba\DataModelCore\EClass` (`setEContainer()`, `eType`,
  constructor with `$eType`). The `ParserNode` of the `ssaezba/parser-support`
  library is not ECore-based, so parsing fails with
  `Call to undefined method ...\ImportSpec::setEContainer()`.
* The ECore-based `ParserNode` generated in `data/php/.../ParserNode.php` is
  incomplete: `semanticError()` is a `TODO` stub, and `getLocationString()` and
  `cleanup()` are missing. `ParserBase::currentNode()` of the library calls
  `new ParserNode()` without arguments.

To be done before redoing it:

[X] ECore moved to its own library `ssaezba/datamodel-core` (namespace
    `Ssaezba\DataModelCore`), see `PhpHelper::CoreNamespace`.
    
[X] `ParserNode` of `ssaezba/parser-support` is ECore-based and abstract (generated
    from its `cdml/parser-support.cdml`, published to the tool through Composer).
    `getLocationString()` and `semanticError()` are in `ParserNodeOperations`;
    `cleanup()` comes from `EClass`; `ParserBase::currentNode()` uses an anonymous node.
[X] `core-types.cdml` moved to `ssaezba/datamodel-core` (`cdml/`). The tool adds the
    `cdml/` directory of every installed package to the include path.
    

[X] Recovered from `1ea29e8`: `classifierEType` (instead of `eType` in `EClassifier`),
    `container` transient, `ELiteralValue.classifier` as optional reference, `check --json`,
    JSON singletons in `config/app.php`, `php-json` target in `src/1-cdml/Makefile` (now `spec/Makefile`, target `model`), abstract
    `JSONWriter`/`JSONReader`, and the default `$eType = self::eType` in the constructors (the
    classes of `src/Code` extend the model classes and call `parent::__construct()`).
[X] `src/Model` regenerated (with `ModelFactory`, `ModelJSONReader` and `ModelJSONWriter`); the
    tool regenerates itself identically and `check --json` writes the parsed model.
[X] `grammar-gen` models converted to CDML and regenerated (ECore-based). Its classes of `src/Code`
    override some access methods, so it generates with `php --no-final-accessors`.
[X] A transient class can contain serializable objects: the PHP generator only sets the
    `eContainer` when the containing class is serializable.
[X] Map indexes can be enumerations: the key is the identifier of the literal (`toIdent`,
    `To_Ident` in Ada). Generated for PHP, C++ and Ada (compiled in the tests of the C++ and Ada
    runtime libraries).
[X] JSON reading works (`ssaezba/datamodel-core` 0.2): the round trip of `check --json` gives
    the same document. The serialized object must be self-contained; writing and reading fail
    with one error listing every missing referenced object. `check --json` writes an
    `ESpecificationSet` (the main specification and the ones it loads, recursively).
[X] References to objects outside the serialized data (issue #13): the resolution kinds `lazy`, `volatile`
    and `remote` (new) in PHP with JSON. Lazy: resolved when another document adds the target objects to the same
    `EResource` (`JSONDeserializer::readInto()`); volatile: on every access; remote: by URI, with a `RemoteResolver`
    registered in the `EResource` (`file://` in `datamodel-core`), cached, with `fetch()` and `refresh<Name>()`.
    The self-contained check still fails for normal references.
[X] HTTP resolver for `remote` references and RDF serialization (phase 2, PHP): `ssaezba/datamodel-rdf` library (RDF/XML,
    Turtle, JSON-LD with `ml/json-ld`; `HTTPResolver` over the client of EasyRdf) and `cdt-datamodel-tool php -s rdf`.
    Vocabularies with `extension` and `with rdf::vocabulary = alias`; `rdf::type`, `rdf::property` and `rdf::path`; every
    object has a URI (fragment for the contained ones), the records are blank nodes; `cdml::key` for the URIs.
[ ] RDF: enumerations as URIs of a value (`shop:Toys`) instead of literals; OSLC Resource Shapes; HTTP services (service
    providers, catalogs, queries); maps of values and of deferred references (the keys need an intermediate node);
    `xml:base` in the written documents (EasyRdf does not write it); cache of the documents of `HTTPResolver` (two
    fragments of a document download it twice); references that point outside the document (today only `remote`);
    C++ and Ada; a tool that suggests mappings to standard vocabularies.
[ ] Primary key as a keyword of the grammar (`name : EString is key;`), instead of the annotation `with cdml::key = true`. It
    is more powerful in the long term: the grammar excludes by itself the flags that make no sense in a key (`transient`,
    `derived` and `alias`, and maybe `readonly` and `writeonly`), and it changes the generated code (the URIs of the RDF
    serialization), so it should be a construct of the language. Everything reads the key with `EAttribute::isKey()` and
    `EClassType::findKeyAttribute()`: the change is the grammar and `isKey()`, and the checks of the key in `RdfNames::check()`
    that the grammar already imposes are removed.
[ ] Resolution kinds in containment references (to split a model into files) and `remote volatile`: the format of a
    contained child "by identifier" and the `eContainer` link at resolution are needed.
[ ] C++ and Ada: the generators ignore the resolution kind of a reference.
[ ] Primary key as the `eId` (phase 2 has the annotation `cdml::key`, used for the URIs of RDF only): an `EString` attribute that acts as the `eId` (`getEId()` returns it), so that a document can refer to
    an object without knowing the generated eId (needed for OSLC). Criteria: (a) uniqueness: the effective eId is
    qualified with `eType` + field, so two classes with the same name do not collide in `contents`; (b) single
    assignment: it can be set only once, while it is empty; (c) it must have a value (non-empty string) before the
    object is added to an `EResource` or to a containment (checked, or with an extra CDML flag, to be decided);
    (d) the setter of the attribute updates the eId and `contents` is indexed with the final value; (e) the type must
    be `EString`. Nothing reads `_eId` but `getEId()`, and the only search by identifier is `EResource::resolve()`.

# Pending: generator bugs found while documenting the output (doc/OUTPUT.md)

[X] Interfaces: the C++ generator fails (`CppOperation::generateHeaderDeclaration()` does not exist): it generates
    pure virtual declarations (#4).
[X] Interfaces in PHP: methods without `abstract`, `implements` in the classes, skipped by the JSON generator (#12).
[X] PHP: an attribute of a record type is declared nullable (`private ?Price $_price = null`), its accessors keep `Price` (#11).
[X] PHP: a quoted default value is only quoted for `string` (`EDouble` gives `0.0`, not `'0.0'`) (#8, PHP part).
[ ] core-types.cdml: write the numeric defaults without quotes (`= 0.0`).
[X] C++: `<Package>EPackage.hpp` forward-declares enumerations as `class X;` (they are `enum class`) (#2).
[X] C++: constructors with a `void` return type (#1); record attributes of incomplete types (#3).
[X] Ada: the root package lacks the `with Ada.Containers...` clauses; function templates have no `return`;
    `--no-split-packages` makes the package `with` itself (#5, #6, #7). Circular dependencies between units are
    broken with `limited with` (classification of the dependencies, `src/Code/Dependencies`).
[X] `-s json` for C++ and Ada generates nothing (`CppJSONPackage::generateCode()` and the Ada one are empty) (#10).
[X] The parser ignored `is reference` / `is aliased` in the native representations of basic types.
[X] C++ and Ada: overloaded operations: not needed, CDML does not allow overloading (the name of an operation is unique
    in its class), so `cdt-merge-cpp` and `cdt-merge-ada` can find them by name (#15).

# Pending: C++ and Ada runtime libraries (equivalent to ssaezba/datamodel-core)

[X] Create the C++ and Ada runtime libraries of the root types (`EClass`, `EResource`, ...),
    generated from `core-types.cdml`: `datamodel-core-cpp` (CMake, C++20, nlohmann/json) and
    `datamodel-core-ada` (Alire, Ada 2022, GNATCOLL.JSON), regenerated with `cdt-merge-cpp` and
    `cdt-merge-ada` (#9).
[X] C++ generator (`src/Code/Cpp/CppClassType.php`): the constructor of the direct
    children of `EClass` is a special case ("Root serializable class"). As in PHP,
    `EClass` should receive the eType in its constructor and every serializable class
    should pass it to its parent.
[X] Ada generator (`src/Code/Ada/AdaClassType.php`): check how the eType is initialized
    (`<Type>_E_Type` constants and `Init`) once the Ada library exists.
[ ] Publish the libraries (GitHub, Alire index) and decide their versions.


# PHP code generation

## `transient` flag

This *flag* is related to the non-transferable or non-serializable quality.

### Transient package support

Indicates that all types in the package are `transient`.

[X] Allow specifying that the package is `transient`.

### Transient type support

Indicates that the type cannot be transmitted.

[ ] No serialization code is generated.

[X] If the containing package is `transient`, it is not necessary to specify that the type is `transient`.

[ ] Classes can be `transient` explicitly or by inheriting from a `transient` class.

### Transient member support

[ ] A `transient` attribute or reference will not be serialized.

[?] Attributes and references of a `transient` type should also be `transient` to indicate they cannot be transferred/serialized.
[?] If the containing type is `transient` or non-serializable, it should not be necessary to specify that the attribute or reference is `transient`.

[ ] Only `transient` members can be `readonly` or `readwrite`. All serializable members must be readable and writable through the appropriate methods.

## Attribute and reference access methods

[x] Access methods (getters/setters) should be declared final so that nobody overrides them.
    - In Ada this behaviour is hard to achieve. 

## Class initialization code

### Attribute initialization code

[x] Inline initialization with basic types and enumerations.

[x] Explicit initialization with data types defined *in situ*.

[x] An attribute can only be initialized *inline* or through an explicit initialization, but not both.

[x] RecordType attributes with explicit initialization will not initialize the member to null.

### Reference initialization code

References can be initialized to *point* to a new (empty) class or to an initialized object.

[x] *Inline* initialization with empty instances.

[x] A reference can only be initialized *inline* or through an explicit initialization, but not both.

[x] References with *inline* or explicit initialization will not initialize the member to null.

[x] Explicit initialization with objects defined *in situ*.

[x] In a bidirectional relationship, only the container or owner side can be initialized.

[x] Initialization of object lists.


# Cross-language improvements

## Map removeFrom / deleteFrom refactoring

[x] `removeFrom` should receive the Key (String) and remove by key in all languages
[x] Add `deleteFrom` that receives the Element, extracts the key via usedIndex getter, and calls removeFrom
[x] `deleteFrom` only generated when usedIndex is defined
[x] Apply to PHP, C++ and Ada

## Current State / TODO
[x] Ada: containers (Vectors/Maps) instantiated but collection methods partially implemented
[x] Ada: Finalize only nullifies single references, collections need Clear
[x] Ada: Vector remove by value not implemented
[x] C++: needs testing with actual compilation (datamodel-core-cpp: core, test model and shop example)
[x] Ada: needs testing with actual compilation (datamodel-core-ada: core, test model and shop example)
[ ] All: init value code generation (attributeInits, referenceInits) partially implemented

