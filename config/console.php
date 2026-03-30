<?php

return [
    'commands' => [
        "about" => \App\Commands\AboutCommand::class,
        "check" => \App\Commands\CheckCommand::class,
        "php" => \App\Commands\PhpCommand::class,
        "c++" => \App\Commands\CppCommand::class,
    ],
    'defs' => [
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
];