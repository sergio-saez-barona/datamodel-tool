# ITI DataModel Tool - Project Context

## Overview
This is a code generation tool that takes data model definitions written in a custom grammar (IDML/IDML2) and generates code in multiple programming languages. The tool is written in PHP and uses a custom library called `phpfastcode` for code generation.

## Architecture

### Input Pipeline
- **Grammar**: `src/0-ebnf/idml.ebnf` - EBNF grammar with extensions in `<>` for parser actions
- **Parser**: `src/Input/` - Scanner, Parser, IdmlParser that populate the model
- **Model definitions**: `src/1-idml/model.idml` (old syntax), `src/1-idml-ng/model.idml2` (new syntax)
- **Core types**: `data/core-types.idml` - Basic type definitions with native representations per language

### Model (`src/Model/`)
- ~88 auto-generated PHP classes representing the metamodel (EClassType, EAttribute, EReference, etc.)
- `*Operations.php` files contain hand-written code (operations, derived attributes)
- Key classes: ESpecification, EPackage, EClassifier (abstract), EClassType, EDataType, EEnumType, EBasicType, EInterfaceType
- Members: EAttribute, EReference, EOperation, EParameter
- Cardinality: SingleCardinality, ArrayCardinality, MapCardinality
- Init values: ELiteralValue, ETypeExpressionValue, EDataTypeValue, EAttributeListValue, etc.

### Code Generation Pattern
Each target language follows the same pattern:
1. **Factory** (`XxxCodeFactory.php`) - Maps model objects to language-specific extensions
2. **Generator** (`src/Output/XxxGenerator.php`) - Orchestrates the generation
3. **Helper** (`XxxHelper.php`) - Naming conventions for the target language
4. **Model extensions** (`src/Code/Xxx/`) - Classes extending model classes with `generateCode()` methods
5. **StructuralElementTrait** - Shared logic for access method generation (getter/setter/unset/find/add/remove)

### PHP Support (`src/Code/Php/`) - COMPLETE
- Generates one `.php` file per class/datatype/enum
- Uses traits for user code (Operations files)
- PhpStructuralElementTrait decides places internally (class.methods vs trait.methods)
- PhpHelper for naming (camelCase, getMemberName with `_` prefix)
- CodeClassifierInterface with getTypeString() and getDefaultValue()
- IDML comments in generated code (class headers, member declarations, access methods)
- PHPDoc with @return Type[] on collection getters
- cleanup() generation for containment/owner/normal references
- Enum defaults use first literal constant

### C++ Support (`src/Code/Cpp/`) - MOSTLY COMPLETE
- Generates `.hpp` (header) and `.cpp` (source) per class/datatype
- Package header with forward declarations and `typedef std::shared_ptr<X> X_Ptr`
- CppStructuralElementTrait with createAccessMethod returning [$decl, $impl]
- Derived members go to template (XXXOperations.cpp), normal to source
- Refinement uses dynamic_pointer_cast, alias delegates to aliased member
- Containment/owner target back-references in set/unset/add/remove
- cleanup() with if/for constructs from phpfastcode
- CppHelper::generateImports handles includes and using namespace
- CppMember, CppInclude, CppParameter, CTypedef added to phpfastcode

### Ada Support (`src/Code/Ada/`) - IN PROGRESS
- Each ClassType/DataType gets its own child package (.ads/.adb)
- Root package for enums and basic types
- Tagged types extend Limited_Controlled (for Finalize)
- Private record fields with suffixes to avoid keyword conflicts (_Field, _Ref, _Field_Array, etc.)
- Access types (XXX_Access) and container instantiations (XXX_Vectors, XXX_Maps)
- Singleton support: package-level subprograms, internal record + Instance in body
- Create_XXX function + Free (internal via Unchecked_Deallocation) + Destroy_XXX (public)
- overriding Finalize procedure for cleanup
- Separate compilation for user code (operations, derived members)
- AdaStructuralElementTrait with getTargetPrefix() for singleton/normal
- Expression functions removed (incompatible with private types)
- Str::pascal() for Ada naming convention (Pascal_Case with underscores)
- split-packages flag (default true) to control package structure
- AdaHelper::generateImports for with/use clauses
- Parameter default values support

## phpfastcode Library (`vendor/iticps/phpfastcode/`)
Custom code generation library with language-specific constructs:
- **Core**: Node, Block, TextBlock, Text, View, PlaceHolderTrait, File, Directory
- **C**: CFile, CFunction, CParameter, CIf, CForEach, CSentence, CCommentBlock, CTypedef
- **C++**: CppClass, CppMethod, CppMember, CppInclude, CppEnumClass, CppNamespace, CppParameter, CppForEach
- **PHP**: PhpClass, PhpInterface, PhpMethod, PhpMember, PhpTrait, PhpFile
- **Ada**: AdaPackageSpec, AdaPackageBody, AdaRecord, AdaTypeExtension, AdaProcedure, AdaFunction, AdaParameter, AdaVarDecl, AdaTypeDecl, AdaWith, AdaGenericInstance, AdaFileSpec, AdaFileBody
- Magic methods: `addXxx()` resolves to `appendNode("xxx", ...)` via Block::__call
- Places system: `at("class.methods.public")` for hierarchical navigation
- CodeView facade for global place management with `link()` and `at()`

## Key Design Decisions
- Model extensions use Factory pattern to replace base model classes with language-specific ones
- Each member (attribute/reference/operation) generates its own code via generateCode()
- StructuralElementTrait orchestrates which access methods to generate based on permissions and cardinality
- createAccessMethod() decides the target place (normal code vs template) based on isDerived
- generateText() methods on model classes produce IDML2 syntax for comments

## Current State / TODO
- Ada: containers (Vectors/Maps) instantiated but collection methods partially implemented
- Ada: Finalize only nullifies single references, collections need Clear
- Ada: Vector remove by value not implemented
- C++: needs testing with actual compilation
- Ada: needs testing with actual compilation
- All: init value code generation (attributeInits, referenceInits) partially implemented

## Configuration
- `config/app.php` - Providers, generators, factories for each language
- `config/console.php` - Commands and flags (split-packages for Ada)
- `config/code.php` - Code generation settings (authors, license, etc.)
- `config/idml.php` - IDML parser settings

## Examples
- `examples/basic-1/` - Old IDML syntax
- `examples/basic-2/` - New IDML2 syntax with generated output in php/, cpp/, ada/
