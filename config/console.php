<?php

return [
    'commands' => [
        "check" => \Ssaezba\DataModel\App\Commands\CheckCommand::class,
        "php" => \Ssaezba\DataModel\App\Commands\PhpCommand::class,
        "c++" => \Ssaezba\DataModel\App\Commands\CppCommand::class,
        "ada" => \Ssaezba\DataModel\App\Commands\AdaCommand::class,
    ],
    'defs' => [
    ],
    "check" => [
        "flags" => [
            "json" => [false, "Save the parsed CDML files in JSON format"],
            "normalize-ids" => [false, "With --json, write the eIds as e1, e2... so the same model always gives the same text"],
        ],
    ],
    "php" => [
        "defs" => [
        ],
        "flags" => [
            "final-accessors" => [true, "Declare the access methods of attributes and references as final (default: true)"],
        ],
    ],
    "c++" => [
        "defs" => [
        ],
        "flags" => [
        ],
    ],
    "ada" => [
        "defs" => [
        ],
        "flags" => [
            "split-packages" => [true, "Generate each class/record in its own child package (default: true)"],
        ],
    ],
];