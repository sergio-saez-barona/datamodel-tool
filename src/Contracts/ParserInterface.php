<?php

namespace ItiCps\Idmt\Contracts;

interface ParserInterface
{
    public function parseFile(string $file, bool $debug = false);
    public function parseString(string $string, bool $debug = false);
    public function getModel() : ?ModelInterface;
}