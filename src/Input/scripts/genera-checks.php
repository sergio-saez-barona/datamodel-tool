#! /usr/bin/php
<?php

if (count($argv) == 1) {
    die("\n\t" . basename($argv[0]) . " <lista-tipos>\n\n");
}

$types_l = file($argv[1]);

$ns = 'ItiCps\Idmt\Model\Analysis';

foreach ($types_l as $type) {
    $type = trim($type);
    echo "use {$ns}\\{$type};\n";
}

echo "\n";

foreach ($types_l as $type) {
    $type = trim($type);
    echo "protected function check{$type}($type \$object)\n";
    echo "{\n";

    echo "}\n\n";
}