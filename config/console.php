<?php

return [
    'commands' => [
        "check" => \App\Commands\CheckCommand::class,
        "php" => \App\Commands\PhpCommand::class,
        "c++" => \App\Commands\CppCommand::class,
        "ada" => \App\Commands\AdaCommand::class,
    ],
    'defs' => [
    ],
    "check" => [
        "flags" => [
            "json" => [false, "Save the parsed CDML files in JSON format"],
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