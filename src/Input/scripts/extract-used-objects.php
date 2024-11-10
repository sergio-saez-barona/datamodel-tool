#! /usr/bin/php
<?php

$input_file = __DIR__ . '/../Parser.php';

function has_createObject(string $input): bool
{
    return str_contains($input, 'createObject') && str_contains($input, '::');
}

function extracts_object_id(string $input): string {
    preg_match('/\(([^)]+)\)/', $input, $matches);
    return explode('::', $matches[1])[1];
}

$types_l = file($input_file, FILE_IGNORE_NEW_LINES);

$types_l = array_filter($types_l, "has_createObject");
$types_l = array_map("extracts_object_id", $types_l);

echo implode(PHP_EOL, $types_l) . "\n";