# CDML: Common Data Modeling Language

CDML is the input language of `cdt-datamodel-tool`. A CDML file describes a data model (packages, classes,
records, enumerations, ...) from which the tool generates code in several programming languages
(see [OUTPUT.md](OUTPUT.md)). CDML replaces the older brace-less IDML syntax, which is no longer supported.

The formal grammar is [`spec/grammar/cdml.ebnf`](../spec/grammar/cdml.ebnf). This document describes each construct
and the rules that the parser and the semantic checks enforce. You can check a file with:

``` shell
$> cdt-datamodel-tool check model.cdml
```

Every example of this document is a complete file that passes this check. Where the grammar accepts something
whose meaning is not defined by the parser or the checks, the text says so.

## Contents

1. [Lexical elements](#lexical-elements)
2. [File structure](#file-structure)
3. [Imports and extensions](#imports-and-extensions)
4. [Packages](#packages)
5. [Type references and cardinalities](#type-references-and-cardinalities)
6. [Basic types](#basic-types)
7. [Enumerations](#enumerations)
8. [Records](#records)
9. [Reserved words of the target languages](#reserved-words-of-the-target-languages)
10. [Classes](#classes)
11. [Attributes](#attributes)
12. [References](#references)
13. [Operations](#operations)
14. [Interfaces](#interfaces)
15. [Initializations and values](#initializations-and-values)
16. [Annotations](#annotations) (and [RDF annotations](#rdf-annotations))
17. [Transient elements](#transient-elements)
18. [Summary of semantic errors](#summary-of-semantic-errors)

## Lexical elements

| Token     | Description                                                                          |
|-----------|--------------------------------------------------------------------------------------|
| `IDENT`   | Identifier: `[a-zA-Z_][a-zA-Z0-9_]*`.                                                |
| `STRING`  | Text between double quotes. A backslash escapes the next character (`\"`).           |
| `INTEGER` | Integer number, e.g. `42`.                                                           |
| `DECIMAL` | Number with decimals, e.g. `3.14`.                                                   |

### Comments

``` text
// Line comment
/* Block comment */
```

A comment whose text starts with `*` (`//* ...` or `/** ... */`) is a documentation comment. The element that starts in
the next token (package, type, member, operation, parameter, enumeration literal...) keeps its text, without the comment
marks and the leading `*` of each line, in its `documentation` attribute, and the JSON of `check --json` includes it. The
`cdml` command writes it back. Normal comments are not kept.

## File structure

``` ebnf
cdml_spec ::= { import_spec | extension_spec }* package_spec .
```

A file contains any number of `import` and `extension` declarations, followed by exactly one `package`.
Statements `import` and `extension` end with `;`.

## Imports and extensions

### Import

``` text
import "<file>.cdml" as <Alias>;
```

Loads another CDML file and makes its package available under `<Alias>`. The imported types are used with the
qualified name `Alias::Type` (see [Type references](#type-references-and-cardinalities)).

The file name is searched in the include path. The include path contains the `cdml/` directory of every Composer
package installed with the tool, plus the directories given with `-I` / `--include`.

Rules checked by the parser:

* The same file cannot be imported twice in one file (`File '...' has already been included as '...'`).
* An import cannot be recursive (`File '...' has been included recursively`).
* The package name cannot be the alias of an import (`Package name '...' clashes with imported file`).
* A class name cannot be the name of an imported type (`Class name '...' clashes with imported type`).
* A qualified reference to an alias that has not been imported is an error (`Package '...' has not been imported!`).

The file `core-types.cdml` is imported implicitly as `ECore` in every file (see
[Predefined types](#predefined-types)); the list of implicit imports is the `imports` entry of `config/cdml.php`.

Example (two files; the second imports the first one):

``` cdml
// file: shapes_base.cdml
package Shapes.Base {
    class Shape is abstract {
        name : EString;
    }
}
```

``` cdml
// file: shapes.cdml
import "shapes_base.cdml" as Base;

package Shapes {
    class Circle extends Base::Shape {
        radius : EDouble;
    }
}
```

### Extension

``` text
extension "<url>" as <Name>;
```

Declares an annotation namespace `Name` (identified by `url`) that can be used in
[annotations](#annotations). `config/cdml.php` declares four extensions that are available in every file:
`eData` (`http://iti.es/ecore/ExtendedMetaData`), `eCode` (`http://iti.es/ecore/GenModel`), `rdf`
(`http://www.w3.org/1999/02/22-rdf-syntax-ns#`) and `cdml` (`https://github.com/sergio-saez-barona/datamodel-tool/cdml`).
Declaring one of them again is an error (an extension name is unique).

The parser does not check that the name used in an annotation has been declared, except for the annotations of `rdf` and
`cdml` (see [RDF annotations](#rdf-annotations)), where the aliases of the vocabularies have to be declared with `extension`.

## Packages

``` ebnf
package_spec ::= "package" { IDENT '.' }* IDENT [ "is" "transient" ] { annotation }* '{' { package_element }+ '}' .
```

A package has a name, which can be qualified with dots (`Company.Product.Model`), and at least one element:
a class, interface, record, basic type or enumeration. Elements can appear in any order, and an element can
refer to types defined later in the same package.

The only package option is `transient`: all the classes, attributes and references of the package become
`transient` (see [Transient elements](#transient-elements)). A package can have [annotations](#annotations), after
the flags and before the `{` (`package Shop is transient with rdf::vocabulary = shop {`).

``` cdml
package Company.Product.Model {
    class Empty;
}
```

## Type references and cardinalities

A *type reference* is `Name` or `Alias::Name`:

* `Name` refers to a type of the current package or to one of the types of the implicit `ECore` import.
* `Alias::Name` refers to a type of an imported file, using the import alias.

Attributes, references, parameters and returned values use a type followed by an optional cardinality:

| Syntax            | Cardinality                                                                                  |
|-------------------|----------------------------------------------------------------------------------------------|
| *(nothing)*       | Single value, required.                                                                      |
| `?`               | Single value, optional.                                                                      |
| `[]`              | Array with any number of elements.                                                           |
| `[min..max]`      | Array with a range. `min` and `max` are integers and each one can be omitted (`[1..]`, `[..4]`, `[2..5]`). |
| `{}`              | Map. Elements are accessed by a key.                                                         |
| `{ index }`       | Map whose key is the attribute `index` of the element type.                                  |

The grammar accepts the ranges without further validation: the parser does not check that `min <= max`.

``` cdml
package Cardinalities {
    class Item {
        name : EString;
    }
    class Holder {
        single : EInt;
        optional : EInt ?;
        anyNumber : EInt [];
        atLeastOne : EInt [1..];
        atMostFour : EInt [..4];
        betweenTwoAndFive : EInt [2..5];
        byKey : EString {};
        items -> Item { name };
    }
}
```

For maps with `{ index }` the index must be an attribute of the element type, of type `EString` or of an
enumeration type (otherwise: `Map index '...' not found in '...'` or `Map index '...' has an incorrect type`).
Map keys are always strings: with an enumeration index, the key is the identifier of the literal (the
`toIdent` conversion of the generated enumeration, `To_Ident` in Ada). Maps without
an index name (`{}`) have no such check. The index attribute is looked up in a record or class type; for any other kind of
type (for example, `x : EString { y }`) the error is `Map index 'y' not supported in 'ECore::EString'`.

## Predefined types

The `ECore` package (file `core-types.cdml`, published by the `ssaezba/datamodel-core` library) is imported
implicitly. It defines:

| Kind       | Types                                                                                         |
|------------|-----------------------------------------------------------------------------------------------|
| Basic      | `EBoolean`, `EByte`, `EUByte`, `EShort`, `EUShort`, `EInt`, `EUInt`, `ELong`, `EULong`, `EFloat`, `EDouble`, `EString`, plus `EJSONInput` and `EJSONOutput`. |
| Class      | `EClass` (abstract root of all serializable classes), `EResource`, `EPackageFactory`, `EFactoryRegistry`, `EWriter`, `EReader`, `ESerializer`, `EDeserializer`, `JSONWriter`, `JSONReader`, `JSONSerializer`, `JSONDeserializer` and their helper classes. |

The basic types are mapped to Ada, C++ and PHP types by their [native representations](#basic-types).
`EClass` declares the attributes `eId` and `eType` and the references `eContainer` and `eResource`
(see [Classes](#classes) and the file for the full list).
The file itself is CDML; open it to see the exact mapping of each type.

## Basic types

``` ebnf
basic_type_spec ::= "type" IDENT { annotation }* '{' { native_representation ';' }+ '}' .
native_representation ::=
    "in" STRING "as" STRING [ "=" literal ] [ "is" ( "aliased" | "reference" ) ] [ "requires" STRING { ',' STRING }* ]
    { annotation }* .
```

A basic type is a primitive type whose representation is given for each target language. Every line defines
the *native representation* in one language:

* `in "<language>"`: target language (the core types use `"ada"`, `"c++"` and `"php"`).
* `as "<native type>"`: name of the type in that language.
* `= <literal>`: default value, as an identifier, integer, decimal or string literal.
* `is aliased` or `is reference`: the native kind of the type. The grammar defines these two flags; the
  document does not describe the effect on the generated code, which is defined by each code generator.
  The core types use `is reference` for `std::string` in C++.
* `requires "<file>", ...`: list of dependencies (for example, an Ada package or a C++ header) that the
  generated code needs.

Basic types can be used as the type of attributes (see [Attributes](#attributes)).

``` cdml
package Custom.Types {
    type Money {
        in "php" as "float" = "0.0";
        in "c++" as "double" = "0.0";
        in "ada" as "Long_Float" = "0.0";
    }
    type Buffer {
        in "c++" as "std::vector<char>" is reference requires "vector";
        in "php" as "string";
    }
    class Invoice {
        total : Money;
    }
}
```

## Enumerations

``` ebnf
enum_type_spec ::= "enum" IDENT { annotation }* '{' literal ',' literal { ',' literal }* [ ',' ] '}' .
literal ::= ( IDENT | STRING ) [ "as" STRING ] [ '=' INTEGER ] .
```

An enumeration has at least two literals, separated by commas (a trailing comma is allowed).
A literal is an identifier or a string, with two optional parts:

* `as "<label>"`: text used to represent the literal. If omitted, the label is the name of the literal.
* `= <integer>`: numeric value of the literal.

The parser does not check for duplicate names or values, and the meaning of omitted values is defined by the code
generators (the text output of the model omits `= 0`).

``` cdml
package Colors {
    enum Color {
        Red,
        Green as "green",
        Blue = 4,
        "Dark gray" as "dark-gray" = 7,
    }
    class Pixel {
        color : Color = Red;
    }
}
```

## Records

``` ebnf
record_type_spec ::= "record" IDENT { annotation }* '{' { attribute | operation | attribute_init }+ '}' .
```

A record is a structure with value semantics. Its body has at least one member, each one ended by `;`:

* [Attributes](#attributes) (the type of an attribute is another record, an enumeration or a basic type).
* [Operations](#operations).
* [Attribute initializations](#initializations-and-values) (`name = value;`).

A record cannot declare references, and it has no inheritance. Attribute aliases are only allowed in classes.

``` cdml
package Geometry {
    record Point {
        x : EInt = 0;
        y : EInt = 0;
        label : EString;
        label = "origin";
        distanceTo(other : Point) : EDouble;
    }
}
```

## Reserved words of the target languages

A name of the model that is a reserved word of the language of the generated code gives invalid code, so the
generators reject it with an error that names the element, the word and the languages (`Class 'Extends' cannot be
generated in PHP: 'Extends' is a reserved word. Rename it`). The CDML language itself has no such restriction, so the
check depends on the language:

* `cdt-datamodel-tool php`, `c++` and `ada` check the names for their own language before generating. A model that is
  only generated in PHP can have a class called `Task`, which Ada does not accept.
* `cdt-datamodel-tool check` does not check them unless you ask for it: `check --lang php`, `--lang php,ada` or
  `--lang all`.

| Element | PHP | C++ | Ada |
|---------|-----|-----|-----|
| class, interface, record, enumeration | reserved word, in any case | keyword, in lower case (`Class` is valid, `class` is not) | reserved word, in any case |
| operation and its parameters | valid | keyword | reserved word |
| each name of the path of a package | valid (`namespace Demo\Use`) | keyword | reserved word |
| enumeration literal | only `class` (`Status::Class` is not a valid class constant) | valid | reserved word |
| attribute and reference | valid | valid | valid |

The attributes and references are written as members, accessors and parameters with a prefix or a suffix (`_class`,
`getClass`, `Class_Value`), which are always valid. PHP and Ada do not distinguish upper and lower case (`Extends`,
`USE` and `use` are the same word) and C++ does.

**PHP** (`enum`, the predefined classes such as `Exception` or `DateTime`, and the contextual keywords are valid):
`abstract`, `and`, `array`, `as`, `break`, `callable`, `case`, `catch`, `class`, `clone`, `const`, `continue`, `declare`, `default`, `die`, `do`, `echo`, `else`, `elseif`, `empty`, `enddeclare`, `endfor`, `endforeach`, `endif`, `endswitch`, `endwhile`, `eval`, `exit`, `extends`, `final`, `finally`, `fn`, `for`, `foreach`, `function`, `global`, `goto`, `if`, `implements`, `include`, `include_once`, `instanceof`, `insteadof`, `interface`, `isset`, `list`, `match`, `namespace`, `new`, `or`, `print`, `private`, `protected`, `public`, `readonly`, `require`, `require_once`, `return`, `static`, `switch`, `throw`, `trait`, `try`, `unset`, `use`, `var`, `while`, `xor`, `yield`, `__halt_compiler`, `self`, `parent`, `int`, `float`, `bool`, `string`, `iterable`, `object`, `mixed`, `void`, `null`, `true`, `false`, `never`.

**C++** (the keywords of [cppreference.com](https://cppreference.com/cpp/keyword), with the alternative tokens such as
`and` and `not`; the identifiers with a special meaning, such as `final`, `override`, `import` and `module`, are valid):
`alignas`, `alignof`, `and`, `and_eq`, `asm`, `atomic_cancel`, `atomic_commit`, `atomic_noexcept`, `auto`, `bitand`, `bitor`, `bool`, `break`, `case`, `catch`, `char`, `char8_t`, `char16_t`, `char32_t`, `class`, `compl`, `concept`, `const`, `consteval`, `constexpr`, `constinit`, `const_cast`, `continue`, `contract_assert`, `co_await`, `co_return`, `co_yield`, `decltype`, `default`, `delete`, `do`, `double`, `dynamic_cast`, `else`, `enum`, `explicit`, `export`, `extern`, `false`, `float`, `for`, `friend`, `goto`, `if`, `inline`, `int`, `long`, `mutable`, `namespace`, `new`, `noexcept`, `not`, `not_eq`, `nullptr`, `operator`, `or`, `or_eq`, `private`, `protected`, `public`, `register`, `reinterpret_cast`, `requires`, `return`, `short`, `signed`, `sizeof`, `static`, `static_assert`, `static_cast`, `struct`, `switch`, `synchronized`, `template`, `this`, `thread_local`, `throw`, `true`, `try`, `typedef`, `typeid`, `typename`, `union`, `unsigned`, `using`, `virtual`, `void`, `volatile`, `wchar_t`, `while`, `xor`, `xor_eq`.

**Ada** (the reserved words of the [Ada 2022 Reference Manual, 2.9](https://docs.adacore.com/live/wave/arm22/html/arm22/arm22-2-9.html)):
`abort`, `abs`, `abstract`, `accept`, `access`, `aliased`, `all`, `and`, `array`, `at`, `begin`, `body`, `case`, `constant`, `declare`, `delay`, `delta`, `digits`, `do`, `else`, `elsif`, `end`, `entry`, `exception`, `exit`, `for`, `function`, `generic`, `goto`, `if`, `in`, `interface`, `is`, `limited`, `loop`, `mod`, `new`, `not`, `null`, `of`, `or`, `others`, `out`, `overriding`, `package`, `parallel`, `pragma`, `private`, `procedure`, `protected`, `raise`, `range`, `record`, `rem`, `renames`, `requeue`, `return`, `reverse`, `select`, `separate`, `some`, `subtype`, `synchronized`, `tagged`, `task`, `terminate`, `then`, `type`, `until`, `use`, `when`, `while`, `with`, `xor`.

The lists are in `src/Code/ReservedWords.php`. The PHP one is compared, in `tests/Code/ReservedWordsTest.php`, with the
PHP that runs the tests (generating a class for each word and running `php -l`), the C++ one with g++ if it is
installed, and the Ada one with GNAT if `GNAT_SETENV` points to the file that sets up its environment
(`GNAT_SETENV=~/setenv-gnat-alire-2.1.rc vendor/bin/phpunit`). A few C++ keywords of the technical specifications and
of C++26 (`atomic_cancel`, `atomic_commit`, `atomic_noexcept`, `contract_assert`, `synchronized`) and the Ada
`parallel` are in the lists but are not reserved by g++ and GNAT. Identifiers with a double underscore, or with an
underscore followed by an upper case letter, are reserved for the implementation in C++ and are not checked.

## Classes

``` ebnf
class_type_spec ::= "class" IDENT [ details ] { annotation }* ( '{' { member ';' }* '}' | ';' ) .
details ::= "extends" type [ "implements" type { ',' type }* ] [ "is" normal_options ]
          | "implements" type { ',' type }* [ "is" ( normal_options | transient_options ) ]
          | "is" ( normal_options | transient_options ) .
normal_options ::= "final" [ "singleton" ] | "abstract" | "singleton" .
transient_options ::= "transient" [ normal_options ] .
```

A class has a name, optional inheritance and flags, [annotations](#annotations) and a body in braces. A class
without members can end with `;` instead of a body.

``` cdml
package Library {
    class Book {
        title : EString;
        pages : EInt = 0;
    }
    class Marker;
}
```

### Inheritance

* `extends T`: the class has the superclass `T`, which must be a class. The semantic check expects a class type (`Type of '...' kind is required`); in a quick test,
  extending an enumeration ended with a PHP exception instead of that message.
  Only one superclass is allowed.
* `implements I1, I2`: the class implements the listed [interfaces](#interfaces). Each one must be an interface.

If a class does not use `extends` and it is not `transient`, the parser makes it extend `ECore::EClass`.
The classes without an explicit parent are therefore the direct children of `EClass`.
A `transient` class without `extends` has no superclass.

### Class flags

The flags are written after `is`:

| Flag        | Meaning                                                                             |
|-------------|-------------------------------------------------------------------------------------|
| `abstract`  | The class cannot be instantiated. Abstract classes cannot be used in object initializations. |
| `final`     | The class cannot be extended. Can be combined with `singleton`.                     |
| `singleton` | A single instance of the class exists.                                              |
| `transient` | The class is not serializable (see [Transient elements](#transient-elements)).      |

The allowed combinations follow the grammar:

* After `extends`, only `final`, `final singleton`, `abstract` or `singleton` are allowed. Writing `transient` is
  not possible in this position.
* With `implements` and no `extends`, or with no inheritance at all, `transient` is also allowed, optionally followed
  by `final`, `final singleton`, `abstract` or `singleton`.
* `abstract` cannot be combined with other flags.

``` cdml
package Flags {
    interface Named {
        getName() : EString;
    }
    class Base is abstract {
        id : EInt;
    }
    class Settings is singleton {
        verbose : EBoolean = false;
    }
    class Leaf extends Base is final {
        getName() : EString;
    }
    class Registry extends Base implements Named is final singleton {
        getName() : EString;
    }
    class Scratch is transient final {
        value : EInt;
    }
}
```

The `Scratch` class is declared `transient` explicitly. The same effect is obtained for every class of a package
with `package ... is transient`.

### Members

A class body is a list of members, each one ended by `;`. A member is one of:

* an [attribute](#attributes): `name : Type ...;`
* a [reference](#references): `name -> Type ...;`, `name => Type ...;` or `name ->> Type ...;`
* an [operation](#operations): `name(parameters) ...;`
* an [initialization](#initializations-and-values) of an attribute (`name = value;`) or of a reference
  (`name <- value;`), which can appear after the declaration of the member it initializes.

The attributes and the references of a class share one namespace, also with the inherited ones: a name cannot be
used twice in a class, by an attribute and a reference (`Attribute '...' has the same name as a reference of class
'...'`), nor by a member of a subclass that has the name of an inherited member (`Attribute '...' is trying to
overwrite an inherited attribute` / `... inherited reference`, and the same for references). The generated accessors
would clash.

## Attributes

``` ebnf
attribute ::= IDENT ':' type [ cardinality ] ( '=' value | [ alias_spec ] [ "is" flags ] ) { annotation }* .
alias_spec ::= "alias" IDENT '.' IDENT .
flags ::= visibility [ structural_options ] | structural_options .
structural_options ::= "transient" [ "derived" ] [ permission ]
                      | "derived" [ permission ]
                      | permission .
visibility ::= "internal" | "public" | "protected" | "private" .
permission ::= "readonly" | "writeonly" .
```

An attribute holds data of a record, enumeration or basic type. Using a class as the type of an attribute is an
error (`Kind 'ClassType' is not valid for an attribute`); use a [reference](#references) for classes.

After the type and cardinality, one of these forms can follow (they exclude each other):

* `= value`: inline default value, a literal or `@Type` (see [Values](#initializations-and-values)).
  Inline values cannot be combined with flags or an alias.
* `alias member.field`: the attribute is an alias of the attribute `field` of the class referenced by
  `member` (an existing reference of the same class), optionally followed by `is ...` flags.
* `is ...` flags.

### Attribute flags

| Flag                      | Meaning                                                                          |
|---------------------------|----------------------------------------------------------------------------------|
| `internal`, `public`, `protected`, `private` | Visibility of the attribute. The grammar accepts one of them, and then the structural options. |
| `transient`               | The attribute is not serialized.                                                 |
| `derived`                 | The value is computed. A derived attribute is also `transient`, and the class gets user code (hand-written part). |
| `readonly` / `writeonly`  | Restricts the access methods.                                                    |

Rules:

* A derived attribute cannot be an alias (`Derived attribute '...' cannot be an alias`).
* An alias requires that the reference `member` exists in the class, that its class declares `field`, that both
  attributes have the same type and that `field` has single cardinality. Aliases are only allowed in classes.
* Visibility keywords are accepted by the grammar. This document does not describe their effect on the
  generated code, which depends on each code generator.

``` cdml
package Attributes {
    record Range {
        low : EInt;
        high : EInt;
    }
    class Target {
        name : EString;
    }
    class Sample {
        count : EInt = 0;
        ratio : EFloat = 0.5;
        title : EString = "none";
        enabled : EBoolean ? = true;
        range : Range;
        tags : EString [];
        secret : EString is private;
        cache : EString is transient;
        total : EInt is derived readonly;
        mode : EString is public derived;
        link -> Target;
        linkName : EString alias link.name;
    }
}
```

## References

``` ebnf
reference ::= IDENT relation [ IDENT ':' ] type [ cardinality ]
              ( '<-' ClassName | [ "refines" IDENT ] [ "is" flags_or_resolution ] ) { annotation }* .
relation ::= '->' | '=>' | '->>' .
flags_or_resolution ::= visibility [ structural_options ] | structural_options | "volatile" | "lazy" | "remote" .
```

A reference is a link to objects of a class type. The relation symbol sets its kind:

| Symbol | Kind        | Meaning                                                                         |
|--------|-------------|---------------------------------------------------------------------------------|
| `->`   | Normal      | Plain link. The referenced objects are not owned.                               |
| `=>`   | Containment | The object owns the referenced objects (they are part of it, e.g. serialized inside it). |
| `->>`  | Owner       | The opposite side of a containment: points to the object that contains this one. |

Optional parts, in this order:

* `target :` before the type: name of the reference in the class of the type that is the other end of
  the relationship (bidirectional relationship).
* A cardinality after the type (see [Type references and cardinalities](#type-references-and-cardinalities)).
* `<- ClassName`: inline initialization (see [Values](#initializations-and-values)).
* `refines name`: the reference refines the reference `name`, which must exist in the class (declared or
  inherited). The type of the refining reference must be the type of the refined one or a subclass of it.
* `is ...` flags: the same as for attributes (visibility, `transient`, `derived`, `readonly`/`writeonly`),
  or one resolution kind: `volatile`, `lazy` or `remote` (see [Resolution kinds](#resolution-kinds)). The resolution
  kind cannot be combined with other flags (the grammar offers it as an alternative). `lazy`, `volatile` and `remote`
  are not reserved words: they can still name attributes and references.
### Resolution kinds
A normal reference is *immediate*: when a document is read, the reference is resolved at once against the objects of
the same document, and the serialized object must be self-contained (see [OUTPUT.md](OUTPUT.md#json-serialization)).
A resolution kind defers the resolution until the reference is used:
| Kind       | The reference is resolved                                                                                    |
|------------|--------------------------------------------------------------------------------------------------------------|
| `lazy`     | On its first access, against the `EResource` of the object, and the result is kept. It stays pending until another document adds the target objects to the same `EResource` (`JSONDeserializer::readInto()`). Use it to send a model in several parts. |
| `volatile` | On every access, against the `EResource`, without keeping the result. Use it for simulations, where the objects are replaced. |
| `remote`   | The identifier is a URI. The `EResource` obtains the resource with a `RemoteResolver` registered for the scheme of the URI, on the first access or before with `fetch(uri)`, keeps it in a cache by URI and loads it again with `refresh<Name>()` (or `refreshRemote(uri)` of the `EResource`). Use it to point to resources that another service publishes. |
A reference with a resolution kind is serialized as an identifier (an eId, or a URI for `remote`; a list or a map of
them for collections), like any other reference, but it is exempt from the self-contained rule: the reader keeps the
string and the writer writes it without resolving anything. Normal references keep failing when the object they
reference is not in the document. The generated code is described in [OUTPUT.md](OUTPUT.md#php). Only PHP
implements them; C++ and Ada ignore the resolution kind.
The semantic check rejects the resolution kind of:
* a containment reference (`=>`): `Resolution kind 'lazy' is not valid for a containment reference`;
* the inverse end of a bidirectional relationship (a normal `->` reference with a `target :`): the inverse end is not
  serialized, and it is filled when the owner end is resolved;
* a refinement (`refines`), which uses the kind of the refined reference;
* a reference whose class, or the class that declares it, is not serializable (`Remote reference 'r' needs a
  serializable class`).
The owner end of a bidirectional relationship (`->>`) can have a resolution kind. When it is resolved, it links the
inverse end as its setter does, so the inverse end stays empty until the first access to the owner (for `volatile`, it is
linked again in every access).

### Bidirectional relationships

A bidirectional relationship is a pair of references of two classes. The containment (`=>`) or owner (`->>`) end
names the other end in its `target` part, and the normal (`->`) end names the containment or owner end.
The semantic check enforces:

* The target reference must exist in the referenced class (`Reference '...' not found in class '...'`).
* For `->` (normal), the other end must be a containment or owner reference with a target, and its target must be
  the name of this reference.
* A reference with `->>` always requires a `target :`; without it the check reports
  `Owner relationship '<name> ->> <Type>' requires a target reference`. A `=>` reference does not need a target.
* For `=>` and `->>`, if the other end names a target, it must be this reference.
* For `=>` and `->>`, the class containing the reference must be an instance of the class of the other end's type,
  and the other end (the normal reference) must have single cardinality. The `=>` or `->>` end can have any
  cardinality.
* Two normal references (`->`) cannot form a pair.

The name of a reference cannot equal that of an inherited attribute or reference.

### Refinement and derived references

* A derived reference is also `transient`, and the class gets user code.
* A derived reference cannot refine another reference.
* A containment reference (`=>`) cannot refine another reference.
* The class of a refining reference must derive from the class of the refined reference
  (`Refinement type '...' is not derived from '...'`).

``` cdml
package Trees {
    class Node {
        name : EString;
        parent -> children : Folder ?;
        left -> Node ?;
        right -> Node ?;
    }
    class Folder extends Node {
        children => parent : Node [];
        next -> Folder ? is lazy;
        favorite -> Folder ? refines left;
        sibling -> Node ? is derived readonly;
    }
    class Forest {
        trees => Node [];
        nodes -> Node { name };
    }
}
```

An owner reference needs its target:

``` cdml
package Owners {
    class Item {
        owner ->> content : Box ?;
    }
    class Box {
        content -> owner : Item ?;
    }
}
```

In the previous example, `children => parent : Node []` in `Folder` and `parent -> children : Folder ?` in `Node` name each
other. The ends can also be in the same class. See `examples/basic-2/example.cdml` for the three relation kinds
and the four cardinalities.

## Operations

``` ebnf
operation ::= IDENT '(' [ parameter { ',' parameter }* ] ')' [ ( ':' | '->' ) type [ cardinality ] ]
              [ "is" [ visibility ] ( ext [ "static" ] | "static" [ ext ] ) ] { annotation }* .
parameter ::= [ "in" | "inout" | "out" ] IDENT ( ':' | '->' ) type [ cardinality ] [ '=' literal ] .
ext ::= "final" | "abstract" .
```

An operation has a name, a parenthesized list of parameters (possibly empty), an optional returned type and
optional flags. Operations only declare the signature: the code of the body is written by hand in
the generated user code classes. A non abstract operation makes its class a class with user code.

* The symbol that follows a parameter name or the closing parenthesis gives the *data kind*: `:` is a value and
  `->` is a reference (to a class instance). In the returned type the same symbols are used.
* A parameter can have a direction: `in`, `inout` or `out`. Without a direction, the generators apply their default.
* A parameter can have a default value, a literal (`= 0`, `= true`, `= "text"`).
* An operation without a returned type returns nothing.
* The `is` flags allow `final` or `abstract`, and `static`, with an optional visibility in front. At least one of
  `final`, `abstract` or `static` is needed when `is` is used. `abstract` and `final` are exclusive.

Operations are allowed in classes, records and interfaces (in interfaces the flags are not allowed, see
[Interfaces](#interfaces)).
**Operations cannot be overloaded**: the name of an operation is unique in its class (a second `show(...)` is the
semantic error `An entry 'show' already exists in the 'operations' list`). CDML is a model of structured data with
operations, not a model of everything that can be written in a programming language, and some of the target languages,
such as PHP, have no overloading. Attributes are also unique among the attributes of a class and references among its
references.
An operation cannot have the name of an accessor that the generators write for an attribute or a reference of its
type (`getName`, `setName`, `unsetName`, `addToItems`... see [OUTPUT.md](OUTPUT.md)), nor of an inherited one: the
class would have two methods with the same name. The check compares the names of the three languages (PHP, C++ and
Ada, which is not case sensitive), takes into account the accessors that are really generated (a `readonly` member has
no setter, a `writeonly` one has no getter, an `internal` one has no accessors) and the names changed with
`with eData::get = "..."`, and reports all the clashes in one error (`In php, operation 'getName' has the same name as
the 'get' accessor 'getName' of attribute 'name'; ...`). A *derived* member does not need an operation: its accessors
are generated as methods to implement by hand.

``` cdml
package Operations {
    class Item {
        name : EString;
    }
    class Calculator {
        reset();
        add(value : EInt, scale : EInt = 1) : EInt;
        swap(inout first : EInt, inout second : EInt);
        find(name : EString) -> Item ?;
        all() -> Item [];
        describe(item -> Item, verbose : EBoolean = false) : EString is final;
        create() -> Calculator is static;
        compute(in x : EDouble, out y : EDouble) is public abstract;
    }
}
```

## Interfaces

``` ebnf
interface_spec ::= "interface" IDENT [ "extends" type ] [ "is" "virtual" ] { annotation }*
                   '{' { operation_signature ';' }* '}' .
```

An interface lists operation signatures: name, parameters and returned type, as in [Operations](#operations)
but without flags (all interface operations are public). The body can be empty.

* `extends T`: the interface extends another interface. The grammar accepts a single parent.
* `is virtual`: no real interface is created in the implementation language. The interface is only used
  to force the implementing classes to declare its operations inside CDML.

Classes use an interface with `implements` (see [Classes](#classes)).

``` cdml
package Interfaces {
    interface Printable {
        print() : EString;
    }
    interface Describable extends Printable {
        describe(verbose : EBoolean = false) : EString;
    }
    interface Marker is virtual {
    }
    class Document implements Describable {
        print() : EString;
        describe(verbose : EBoolean = false) : EString;
    }
}
```

## Initializations and values

Attributes and references can be given values in two places: *inline* in the declaration, or in a separate
*initialization* statement of the same class or record body. The inline form is shorter; the separate form allows
structured values (records, lists, objects). A member can have only one of the two
(`Attribute '...' already has a default value` / `Reference '...' already has an inline initialization`).

### Attribute values

| Form                  | Where                         | Example                              |
|-----------------------|-------------------------------|--------------------------------------|
| literal               | inline or separate            | `count : EInt = 3;`, `count = 3;`    |
| `@Type`               | inline or separate            | see below                            |
| record `{ a = 1, ... }` | separate                    | `origin = { x = 0, y = 0 };`         |
| list `[ v1, v2 ]`     | separate                      | `numbers = [1, 2, 3];`               |

Literals:

* Identifier: `true` and `false` (case-insensitive) are boolean literals. Any other identifier is an
  enumeration literal.
* Integer (`42`), decimal (`3.14`) and string (`"text"`).

The semantic check compares the literal with the type of the attribute: numeric types expect numbers,
`EString` expects a string, `EBoolean` expects `true` or `false`, an enumeration expects one of its literals
(`Enum value '...' not found in '...'`), and so on (`Field type '...' expects ...`).

`@Type` is a type expression: the value is a reference to a type (the grammar only defines the syntax; see the
semantic check of the type expression in `src/Model/ETypeExpressionValueOperations.php` for the valid containers).

A record value is a list of `name = value` pairs between braces (fields can be literals, `@Type`, nested
records or lists, as in `attribute_init`). A list value is a list of literals or a list of record values
between brackets. A single-cardinality attribute needs a single value and an array or map attribute needs a list
(`Unexpected list initialization expression` / `Unexpected single value initialization expression`).

The initialized attribute has to exist in the class (including inherited attributes) or record
(`Attribute '...' not found in '...'`).

``` cdml
package Values {
    enum Level { Low, High }
    record Point {
        x : EInt = 0;
        y : EInt = 0;
    }
    record Segment {
        from : Point;
        to : Point;
    }
    class Sample {
        count : EInt = 3;
        ratio : EDouble = 1.5;
        enabled : EBoolean = true;
        text : EString = "hello";
        level : Level = High;
        origin : Point;
        origin = { x = 1, y = 2 };
        segment : Segment;
        segment = { from = { x = 0, y = 0 }, to = { x = 5, y = 5 } };
        numbers : EInt [];
        numbers = [1, 2, 3];
        names : EString [];
        names = ["a", "b"];
        points : Point [];
        points = [ { x = 1, y = 1 }, { x = 2, y = 2 } ];
    }
}
```

### Reference values

| Form                           | Where              | Example                                         |
|--------------------------------|--------------------|-------------------------------------------------|
| `<- Class`                     | inline             | `child => Node <- Node;`                        |
| `<- Class { init, ... }`       | separate           | `child <- Node { name = "x" };`                 |
| `<- [ Class { ... }, ... ]`    | separate           | `children <- [ Node { name = "x" } ];`          |

The inline form creates an object of the given class with default values. In the separate form,
`Class { ... }` creates an object of `Class` and sets its attributes (`name = value`) and references
(`name <- value`) inside the braces, separated by commas; the braces can be empty. A reference with
array or map cardinality takes a list in brackets.

Rules:

* The class used in a value must derive from the type of the reference. It cannot be abstract
  (`An abstract class '...' cannot be used for initialization`).
* Inline initialization (`<- Class`) is only allowed in classes.
* A reference that is part of a bidirectional relationship cannot be initialized
  (`Reference '...' is part of a bidirectional relationship`).
* A single-cardinality reference takes a single object and an array or map takes a list.

``` cdml
package Objects {
    class Item {
        name : EString;
    }
    class Special extends Item {
        weight : EInt = 1;
    }
    class Owner {
        main => Item <- Item;
        extra => Item;
        extra <- Special { name = "extra", weight = 3 };
        others => Item [];
        others <- [
            Item { name = "one" },
            Special { name = "two", weight = 2 },
            Item { }
        ];
    }
}
```

### Parameter default values

A parameter can have a default value, which is a literal: `scale : EInt = 1`.
See [Operations](#operations).

## Annotations

``` ebnf
annotation ::= "with" IDENT "details" key '=' value { ',' key '=' value }*
             | "with" IDENT "::" key '=' value .
```

Any element that ends with `annotations_list` in the grammar can carry annotations: classes, attributes, references,
operations, interfaces, records, basic types, enumerations, native representations (and the elements that
contain them). Annotations are written after the definition of the element and before its `;` or `{`.

An annotation associates the extension namespace `IDENT` (see [Extension](#extension)) with details,
which are key-value pairs. The value is a string or an identifier. Two syntaxes exist:

* `with Name details k1 = "v1", k2 = v2` for any number of details.
* `with Name::key = "value"` for a single detail.

An element can have several annotations, but only one for each extension name: to give several details of the same
extension use the `details` syntax. The meaning of the annotations depends on the code generator that reads them. The
parser stores them and does not interpret them, except the ones of `rdf` and `cdml` (see below).

``` cdml
extension "http://example.com/extension" as myExt;

package Annotated {
    class Person with eData details name = "person", kind = element {
        name : EString with eCode::documentation = "The name";
        age : EInt with myExt details unit = years with eCode::order = "2";
    }
}
```

### RDF annotations

The RDF serialization (`cdt-datamodel-tool php -s rdf`, see [OUTPUT.md](OUTPUT.md#rdf-serialization)) reads the annotations
of the extensions `rdf` and `cdml`. They are checked by `check` even if nobody generates RDF, and a package that has none is
not checked at all.

| Annotation | Element | Value | Effect |
|------------|---------|-------|--------|
| `rdf::vocabulary = shop` | package | alias of an extension declared in the file | The vocabulary (namespace) of the names by default |
| `rdf::type = "dcterms:Agent"` | class, record | a name (see below) | RDF type instead of `<vocabulary><Class>` |
| `rdf::property = "dcterms:title"` | attribute, reference | a name | RDF property instead of `<vocabulary><member>` |
| `rdf::path = "/suppliers/"` | class | path that starts and ends with `/` | The URI of the instances is the path and the key, instead of a fragment. It needs a key attribute (own or inherited). A subclass uses the path of the nearest superclass that has one |
| `cdml::key = true` | attribute | `true` | The attribute is the primary key of the class: see below |

A **name** has one of three forms: a full URI (it has `://`, used as it is); `prefix:local`, where `prefix` is the alias of an
extension (`dcterms:title`, and `rdf:value` with the extension `rdf`); or a local name without `:`, that belongs to the
vocabulary of the package (`rdf::type = "Item"` is `shop:Item`). Without annotations the RDF type of a class is the URL of the
vocabulary followed by the name of the class, and the property of a member the URL followed by the name of the member:
with `rdf::vocabulary = shop`, `shop:Product` and `shop:name` are deduced and nothing has to be written. Annotations are only
needed to use another name or a property of another vocabulary. The local part has to be a valid XML name
(`[A-Za-z_][A-Za-z0-9_.-]*`), because RDF/XML writes it as an element name.

``` cdml
extension "http://example.org/ns/shop#" as shop;
extension "http://purl.org/dc/terms/" as dcterms;

package Test.Shop with rdf::vocabulary = shop {
    class Product {
        name : EString with cdml::key = true;
        title : EString with rdf::property = "dcterms:title";
    }
    class Supplier with rdf details type = "dcterms:Agent", path = "/suppliers/" {
        name : EString with cdml::key = true;
    }
}
```

**The key** (`cdml::key = true`) names an attribute as the primary key of the class instead of the `eId`. The attribute must be
of type `EString`, single (not an array or a map), of a class (not of a record), and neither `transient`, `derived` nor an
alias; a class has one key, counting the inherited one. For now the key is only used to build the URIs of the RDF
serialization (`.../shops/1#pen`, or `/products/pen` with `rdf::path`); `getEId()` does not return it, the setter of the
attribute is a plain setter (it does not check that the value is assigned once or is unique) and `EResource` does not index the
objects by the key. The generators read the key only
with `EAttribute::isKey()` and `EClassType::findKeyAttribute()`, so the key can later be a keyword of the grammar
(`name : EString is key;`) and `getEId()` can return it without changing the models.

The semantic errors of these annotations: a detail that does not exist (`Annotation 'rdf' has no detail 'x'`) or is in another
kind of element; a vocabulary or prefix that is not declared; a name that is not an absolute URI or not a valid XML name; a local name
in a package without `rdf::vocabulary`; an annotation in a transient or derived element; two members of a class or two types of a
package with the same RDF property or type; an invalid `rdf::path`; and the restrictions of the key above.

## Transient elements

`transient` marks what cannot be transmitted or serialized.

* `package ... is transient`: every class, attribute and reference of the package is `transient`.
* A class is `transient` when it is declared with `is transient`, or it is in a transient package.
* A `transient` class without `extends` has no superclass. A non-transient class without `extends` extends `ECore::EClass`.
* A `transient` class cannot extend a serializable class or `EClass` (see below).
* An attribute or reference is `transient` when its flags say so, when its package is `transient`, or when it
  is `derived`.

The semantic check reports `Transient class '...' cannot extend the serializable class '...'` when a transient
class extends `ECore::EClass` or any class that is serializable. A class is serializable when it is not transient and
its chain of superclasses reaches `EClass` through non-transient classes.

The grammar prevents declaring `transient` together with `extends` in the class flags, but a class in a
`transient` package that has an `extends` is made transient by the parser, so the check applies to it.

``` cdml
package Runtime is transient {
    class Cache {
        size : EInt = 0;
    }
    class LruCache extends Cache {
        capacity : EInt = 16;
    }
}
```

The `core-types.cdml` file of `ssaezba/datamodel-core` is an example: its package `ECore` is `transient`.

A transient class can contain (`=>`) objects of serializable classes, for example a local store of objects
received from the network. Since the transient class is not an `EClass`, it is not set as the `eContainer`
of the contained objects.

``` cdml
package Network {
    class Message {
        id : EString;
    }
    class Inbox is transient {
        messages => Message { id };
    }
}
```

## Summary of semantic errors

The parser stops at the first semantic error and reports it with the file and line. The messages
that are defined in the sources are:

| Area            | Error                                                                                      |
|-----------------|--------------------------------------------------------------------------------------------|
| Imports         | File included twice or recursively; package name or class name clashing with an import.   |
| Types           | Name that is a reserved word of the language being generated, with `--lang` in `check` (see [Reserved words of the target languages](#reserved-words-of-the-target-languages)); type not found in a package; package alias not imported; classifier of an unexpected kind (class expected for `extends` and references, interface for `implements`, record/enum/basic type for attributes). |
| Classes         | A transient class that extends `EClass` or a serializable class.                           |
| Operations      | Same name as an accessor of an attribute or reference of the type or inherited (in PHP, C++ or Ada). |
| Attributes      | Same name as a reference of the class, or as an inherited attribute or reference; derived alias; alias to a missing reference or field, or of another type or cardinality; alias outside a class; invalid map index. |
| References      | Overwriting an inherited member; refinement of a missing reference or with a non-derived type; derived or containment reference that refines; incoherent bidirectional relationship; owner reference (`->>`) without a target; resolution kind in a containment reference, in the inverse end of a bidirectional reference or in a refinement; resolution kind in a reference to (or in) a class that is not serializable. |
| Annotations     | Annotations `rdf` and `cdml`: see [RDF annotations](#rdf-annotations). |
| Initializations | Unknown attribute or reference; duplicated default value; list expected / single value expected; literal of the wrong kind; enumeration literal not found; abstract class used as value. |
