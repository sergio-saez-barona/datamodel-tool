<?php

return [
    'commands' => [
        "about" => \App\Commands\AboutCommand::class,
        "check" => \App\Commands\CheckCommand::class,
        "php" => \App\Commands\PhpCommand::class,
        "c++" => \App\Commands\CppCommand::class,
        "ada" => \App\Commands\AdaCommand::class,
    ],
    'defs' => [
    ],
    "check" => [
        "flags" => [
            "json" => [false, "Save the parsed IDML files in JSON format"],
        ]
    ],
    "php" => [
        "defs" => [
        ],
        "flags" => [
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