#! /usr/bin/php
<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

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

$ns = 'Ssaezba\DataModel\Model';

foreach ($types_l as $type) {
    $type = trim($type);
    echo "use {$ns}\\{$type};\n";
}

echo "\n";

foreach ($types_l as $type) {
    $type = trim($type);
    $varname = lcfirst($type);
    echo "protected function check{$type}($type \${$varname}): void\n";
    echo "{\n\n";
    echo "}\n\n";
}