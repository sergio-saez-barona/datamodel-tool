#! /usr/bin/php
<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

$input_file = __DIR__ . '/model-format-classes.txt';
$template = file_get_contents(__DIR__ . '/FormatTemplateClass.php');
$factory = file_get_contents(__DIR__ . '/FormatLangFactory.php');

if (count($argv) < 2) {
    echo "Usage: php generate-derived-format-classes.php <lang>\n";
    exit(1);
}

$LANG = ucfirst($argv[1]);
$FORMAT = "JSON"; 
echo "Language: $LANG\n";
echo "Format: $FORMAT\n";

echo "Reading {$input_file} ...\n";
$types_l = file($input_file, FILE_IGNORE_NEW_LINES);

sort($types_l);

$oldPrefix = "E";

$OUTPUT = __DIR__ . "/Code/$LANG/$FORMAT";

echo "Writing {$OUTPUT} ...\n";
exec("rm -rf {$OUTPUT}");
mkdir($OUTPUT, 0777, true);

$list = [];

foreach ($types_l as $src_class) {
    $dst_class = (str_starts_with($src_class, $oldPrefix)) 
        ? $LANG . $FORMAT . substr($src_class, strlen($oldPrefix)) : $src_class;

    $replacements = [
        "LANG" => $LANG,
        "FORMAT" => $FORMAT,
        "DST_CLASS" => $dst_class,
        "SRC_CLASS" => $src_class,
    ];

    $list[] = "ModelObject::{$src_class} => \\Ssaezba\\DataModel\\Code\\$LANG\\$FORMAT\\{$dst_class}::class";

    $str = str_replace(array_keys($replacements), array_values($replacements), $template);

    $filename = "${OUTPUT}/" . $dst_class . '.php';
    file_put_contents($filename, $str);
}

// Factory
$factory_class = "{$LANG}{$FORMAT}CodeFactory";

$replacements = [
    "LANG" => $LANG,
    "FORMAT" => $FORMAT,
    "FACTORY_CLASS" => $factory_class,
    "LIST" => "Refined objects\n        " . implode(",\n        ", $list),
];

$str = str_replace(array_keys($replacements), array_values($replacements), $factory);

$filename = "{$OUTPUT}/{$factory_class}.php";
file_put_contents($filename, $str);
