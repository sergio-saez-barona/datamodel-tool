#!/usr/bin/env php
<?php

// ------------------ CLI ------------------

$options = getopt("ho:", ["help", "output:"]);

if (isset($options['h']) || isset($options['help'])) {
    showHelp();
    exit(0);
}

// Fichero de salida, sino salida estándar
$outputFile = $outputDir = $options['o'] ?? $options['output'] ?? '/dev/stdout';

// Filtrar argumentos (quitar flags)
$inputFiles = array_filter($argv, function ($arg, $index) use ($options) {
    // Saltamos el índice 0 (nombre del script)
    if ($index === 0) return false;

    // Si el argumento actual es una de las opciones o su valor, lo ignoramos
    if ($arg === '-o' || $arg === '-h' || str_starts_with($arg, '--')) return false;
    
    // Si el argumento anterior fue '-o', este es el valor del directorio, lo saltamos
    global $argv;
    if (isset($argv[$index - 1]) && $argv[$index - 1] === '-o') return false;

    return true;
}, ARRAY_FILTER_USE_BOTH);

if (count($inputFiles) != 2) {
    showHelp();
    exit(1);
}

$userFile = array_shift($inputFiles);
$templateFile = array_shift($inputFiles);

if (!file_exists($userFile)) {
    fwrite(STDERR, "Error: no existe el fichero del usuario: $userFile\n");
    exit(1);
}

if (!file_exists($templateFile)) {
    fwrite(STDERR, "Error: no existe el fichero template: $templateFile\n");
    exit(1);
}

// ------------------ Lógica ------------------

$userCode = file_get_contents($userFile);
$templateCode = file_get_contents($templateFile);

// Comprobar que existe un trait y que es el mismo
$userTrait = obtenerNombreTrait($userCode);
$templateTrait = obtenerNombreTrait($templateCode);

if (empty($userTrait)) {
    fwrite(STDERR, "Error: no existe un trait en el fichero: $userFile\n");
    exit(1);
}

if (empty($templateTrait)) {
    fwrite(STDERR, "Error: no existe un trait en el fichero: $templateFile\n");
    exit(1);
}

if ($userTrait !== $templateTrait) {
    fwrite(STDERR, "Error: los traits no coinciden: $userTrait != $templateTrait\n");
    exit(1);
}

// Sacar nombres de métodos del usuario
$userMethods = extractUserMethodNames($userCode);

// Sacar métodos completos del template
$templateMethods = extractTemplateMethods($templateCode);

// Filtrar los que no existen
$methodsToAdd = [];

foreach ($templateMethods as $name => $code) {
    if (!isset($userMethods[$name])) {
        $methodsToAdd[] = $code;
    }
}

// Insertar antes de la última } del trait
$result = insertBeforeLastBrace($userCode, $methodsToAdd);

// Output
file_put_contents($outputFile, $result);
fwrite(STDERR, "$userFile + $templateFile => $outputFile\n");

// ------------------ Funciones ------------------

/**
 * Comprueba si un fichero contiene un trait y devuelve su nombre.
 * Si no lo encuentra, devuelve null.
 */
function obtenerNombreTrait($contenido): ?string
{
    // Patrón: busca la palabra 'trait', espacios y el nombre del identificador
    if (preg_match('/trait\s+([a-zA-Z_][a-zA-Z0-9_]*)/i', $contenido, $matches)) {
        return $matches[1]; // El índice 1 contiene el nombre capturado
    }
    var_dump($matches);

    return null;
}

function extractUserMethodNames($code): array
{
    $methods = [];

    preg_match_all(
            '/(public|protected|private|static|\s)+\s+function\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*([^{]*)/i',
            $code,
            $matches
    );

    foreach ($matches[2] as $name) {
        $methods[$name] = true;
    }

    return $methods;
}

function extractTemplateMethods($code): array
{
    $methods = [];

    preg_match_all(
            '/(?:\/\/.*\s*)*\s*(public|protected|private|static|\s)+\s+function\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*([^{]*)([^}]*})/i',
            $code,
            $matches,
            PREG_SET_ORDER
    );

    foreach ($matches as $match) {
        $name = $match[2];
        $fullCode = $match[0];

        $methods[$name] = $fullCode;
    }

    return $methods;
}

function insertBeforeLastBrace($code, $methods)
{
    if (empty($methods)) {
        return $code;
    }

    $pos = strrpos($code, '}');

    if ($pos === false) {
        throw new Exception("No se encontró cierre de trait");
    }

    $insertion = "\n\n    " . implode("\n\n    ", $methods) . "\n";

    return rtrim(substr($code, 0, $pos)) . $insertion . substr($code, $pos);
}

function showHelp()
{
    echo "Uso:\n";
    echo "  php merge_traits_regex.php <trait_usuario.php> <trait_template.php> [-o output.php]\n\n";
    echo "Opciones:\n";
    echo "  -o|--output <file>   Escribe el resultado en fichero\n";
    echo "  -h|--help            Muestra esta ayuda\n\n";
    echo "Descripción:\n";
    echo "  Añade métodos del template que no existan en el trait del usuario.\n";
}