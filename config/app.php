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
        \ItiCps\Idmt\Contracts\ModelInterface::class => \ItiCps\Idmt\Providers\ModelSpec::class,
        \ItiCps\Idmt\Contracts\DependenciesInterface::class => \ItiCps\Idmt\Providers\DependencyManager::class,
        \ItiCps\Idmt\Contracts\ParserInterface::class => \ItiCps\Idmt\Input\IdmlParser::class,

        "lang.php" => \ItiCps\Idmt\Output\Php\PhpGenerator::class,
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
        \ItiCps\Code\Contracts\CodeInterface::class => \ItiCps\Code\CodeManager::class,
        \ItiCps\Contracts\CacheInterface::class => \ItiCps\Support\Cache::class,

        "code.c" => \ItiCps\Code\C\CLangSupport::class,
        "code.php" => \ItiCps\Code\Php\PhpLangSupport::class,
    ],


];
