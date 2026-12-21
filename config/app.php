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
        'name' => 'ITI DataModel Tool',

        // Version
        'version' => '0.1',

        // Date
        'date' => '2024-11-05',

        // Short description
        'brief' => 'A tool for generating OO data models in multiple programming languages from IDML description files',

        // List authors
        'authors' => [
            "Sergio Sáez <ssaez@iti.es>",
            "Cyber-Physical Real-Time Systems Group",
            "Research and Development Department",
            "Instituto Tecnológico de Informática"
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
        \ItiCps\Idmt\Contracts\ParserInterface::class => \ItiCps\Idmt\Input\IdmlParser::class,

        // Model serialization support
        "json.model.reader" => \ItiCps\Idmt\Model\ModelJSONReader::class,
        "json.model.writer" => \ItiCps\Idmt\Model\ModelJSONWriter::class,
        "json.model.factory" => \ItiCps\Idmt\Model\ModelFactory::class,

        "json.parser.reader" => \ItiCps\Input\Parser\ParserJSONReader::class,
        "json.parser.writer" => \ItiCps\Input\Parser\ParserJSONWriter::class,
        "json.parser.factory" => \ItiCps\Input\Parser\ParserFactory::class,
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
        \ItiCps\Code\Contracts\CodeInterface::class => \ItiCps\Code\CodeManager::class,
        // Required for CodeView facade
        \ItiCps\Idmt\Contracts\CodeViewInterface::class => \ItiCps\Code\Core\View::class,
        // Required for Cache facade
        \ItiCps\Contracts\CacheInterface::class => \ItiCps\Support\Cache::class,

        // Required for Model facade (app specific)
        \ItiCps\Idmt\Contracts\ModelInterface::class => \ItiCps\Idmt\Providers\ModelSpec::class,

        // Code generators
        "lang.php" => \ItiCps\Idmt\Output\PhpGenerator::class,
        "factory.php" => \ItiCps\Idmt\Code\Php\PhpCodeFactory::class,

        "lang.c++" => \ItiCps\Idmt\Output\CppGenerator::class,
        "factory.c++" => \ItiCps\Idmt\Code\Cpp\CppCodeFactory::class,

        "lang.ada" => \ItiCps\Idmt\Output\AdaGenerator::class,
        "factory.ada" => \ItiCps\Idmt\Code\Ada\AdaCodeFactory::class,

        // Serialization factories (JSON)
        "serializer.php.json" => \ItiCps\Idmt\Code\Php\JSON\PhpJSONCodeFactory::class,
        "serializer.c++.json" => \ItiCps\Idmt\Code\Cpp\JSON\CppJSONCodeFactory::class,
        "serializer.ada.json" => \ItiCps\Idmt\Code\Ada\JSON\AdaJSONCodeFactory::class,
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
        "parser" => \ItiCps\Idmt\Contracts\ParserInterface::class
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
        "code.c" => \ItiCps\Code\C\CLangSupport::class,
        "code.c++" => \ItiCps\Code\Cpp\CppLangSupport::class,
        "code.ada" => \ItiCps\Code\Ada\AdaLangSupport::class,
        "code.php" => \ItiCps\Code\Php\PhpLangSupport::class,
    ],

];
