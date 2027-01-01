#! /usr/bin/php
<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

$input_file = __DIR__ . '/model-classes.txt';
$template = file_get_contents(__DIR__ . '/TemplateClass.php');
$factory = file_get_contents(__DIR__ . '/LangFactory.php');

exec("rm -rf " . __DIR__ . "/Code");
mkdir(__DIR__ . "/Code");

echo "Reading {$input_file} ...\n";
$types_l = file($input_file, FILE_IGNORE_NEW_LINES);

sort($types_l);

$LANG = "Cpp";
$oldPrefix = "E";

$list = [];

foreach ($types_l as $src_class) {
    $dst_class = (str_starts_with($src_class, $oldPrefix)) ? $LANG . substr($src_class, strlen($oldPrefix)) : $src_class;

    $replacements = [
        "LANG" => $LANG,
        "DST_CLASS" => $dst_class,
        "SRC_CLASS" => $src_class,
    ];

    $list[] = "ModelObject::{$src_class} => \\Ssaezba\\DataModel\\Code\\$LANG\\{$dst_class}::class";

    $str = str_replace(array_keys($replacements), array_values($replacements), $template);

    $filename = __DIR__ . "/Code/" . $dst_class . '.php';
    file_put_contents($filename, $str);
}

// Factory
$factory_class = "{$LANG}CodeFactory";

$replacements = [
    "LANG" => $LANG,
    "FACTORY_CLASS" => $factory_class,
    "LIST" => "Refined objects\n        " . implode(",\n        ", $list),
];

$str = str_replace(array_keys($replacements), array_values($replacements), $factory);

$filename = __DIR__ . "/Code/{$factory_class}.php";
file_put_contents($filename, $str);
