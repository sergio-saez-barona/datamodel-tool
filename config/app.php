<?php

return [

    /**
     *--------------------------------------------------------------------------
     * Application Info
     *--------------------------------------------------------------------------
     *
     * These values are used when the application needs to show information
     * about itself.
     *
     */

    'info' => [
        // Name
        'name' => 'DataModel Tool',

        // Version
        'version' => '0.5.0',

        // Date
        'date' => '2027-01-02',

        // Short description
        'brief' => 'A tool for generating OO data models in multiple programming languages from CDML description files',

        // List authors
        'authors' => [
            "Sergio Sáez <ssaezba@upv.edu.es>",
            "Instituto Universitario Mixto Tecnológico de Informática",
            "Universitat Politècnica de València"
        ],
    ],

    /**
     *--------------------------------------------------------------------------
     * Logging Configuration
     *--------------------------------------------------------------------------
     *
     * Here you may configure the log settings for your application.
     *
     */

    'log_level' => \Psr\Log\LogLevel::INFO,

    /**
     *--------------------------------------------------------------------------
     * Singleton Class Aliases
     *--------------------------------------------------------------------------
     *
     * This array of class aliases will be registered when this application
     * is started. However, feel free to register as many as you wish as
     * the aliases are "lazy" loaded, so they don't hinder performance.
     *
     * These aliases are registered as singletons.
     *
     */

    'singletons' => [
        \Ssaezba\DataModel\Contracts\ParserInterface::class => \Ssaezba\DataModel\Input\CdmlParser::class,

        // Model serialization support
        "json.model.reader" => \Ssaezba\DataModel\Model\ModelJSONReader::class,
        "json.model.writer" => \Ssaezba\DataModel\Model\ModelJSONWriter::class,
        "json.model.factory" => \Ssaezba\DataModel\Model\ModelFactory::class,

        "json.parser.reader" => \Ssaezba\ParserSupport\ParserSupportJSONReader::class,
        "json.parser.writer" => \Ssaezba\ParserSupport\ParserSupportJSONWriter::class,
        "json.parser.factory" => \Ssaezba\ParserSupport\ParserSupportFactory::class,
    ],

    /**
     *--------------------------------------------------------------------------
     * Class Aliases
     *--------------------------------------------------------------------------
     *
     * This array of class aliases will be registered when this application
     * is started. However, feel free to register as many as you wish as
     * the aliases are "lazy" loaded, so they don't hinder performance.
     *
     * These aliases are registered as not shared.
     *
     */

    'classes' => [
        // Required for Code facade
        \Ssaezba\PhpFastCode\Contracts\CodeInterface::class => \Ssaezba\PhpFastCode\CodeManager::class,
        // Required for CodeView facade
        \Ssaezba\DataModel\Contracts\CodeViewInterface::class => \Ssaezba\PhpFastCode\Core\View::class,
        // Required for Cache facade
        \Ssaezba\AppSupport\Contracts\CacheInterface::class => \Ssaezba\AppSupport\Support\Cache::class,

        // Required for Model facade (app specific)
        \Ssaezba\DataModel\Contracts\ModelInterface::class => \Ssaezba\DataModel\Providers\ModelSpec::class,

        // Code generators
        "lang.php" => \Ssaezba\DataModel\Output\PhpGenerator::class,
        "factory.php" => \Ssaezba\DataModel\Code\Php\PhpCodeFactory::class,

        "lang.c++" => \Ssaezba\DataModel\Output\CppGenerator::class,
        "factory.c++" => \Ssaezba\DataModel\Code\Cpp\CppCodeFactory::class,

        "lang.ada" => \Ssaezba\DataModel\Output\AdaGenerator::class,
        "factory.ada" => \Ssaezba\DataModel\Code\Ada\AdaCodeFactory::class,

        // Serialization factories (JSON)
        "serializer.php.json" => \Ssaezba\DataModel\Code\Php\JSON\PhpJSONCodeFactory::class,
        "serializer.c++.json" => \Ssaezba\DataModel\Code\Cpp\JSON\CppJSONCodeFactory::class,
        "serializer.ada.json" => \Ssaezba\DataModel\Code\Ada\JSON\AdaJSONCodeFactory::class,
        // Serialization factories (RDF, PHP only)
        "serializer.php.rdf" => \Ssaezba\DataModel\Code\Php\RDF\PhpRDFCodeFactory::class,
    ],

    /**
     *--------------------------------------------------------------------------
     * Interface Aliases
     *--------------------------------------------------------------------------
     *
     * This array of class aliases will be registered when this application
     * is started.
     *
     * These aliases are registered as aliases.
     * A real class must exist on singletons or classes arrays.
     *
     */

    'aliases' => [
        "parser" => \Ssaezba\DataModel\Contracts\ParserInterface::class
    ],

    /**
     *--------------------------------------------------------------------------
     * Auto-loaded Service Providers
     *--------------------------------------------------------------------------
     *
     * The service providers listed here will be automatically loaded on each
     * execution of your application. Feel free to add your own services to
     * this array to grant expanded functionality to your applications.
     *
     */

    'providers' => [
        "code.cdml" => \Ssaezba\PhpFastCode\Cdml\CdmlLangSupport::class,
        "code.c" => \Ssaezba\PhpFastCode\C\CLangSupport::class,
        "code.c++" => \Ssaezba\PhpFastCode\Cpp\CppLangSupport::class,
        "code.ada" => \Ssaezba\PhpFastCode\Ada\AdaLangSupport::class,
        "code.php" => \Ssaezba\PhpFastCode\Php\PhpLangSupport::class,
    ],

];
