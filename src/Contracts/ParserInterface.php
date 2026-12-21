<?php

namespace Ssaezba\DataModel\Contracts;

interface ParserInterface
{
    public function parseFile(string $file, bool $debug = false);
    public function parseString(string $string, bool $debug = false);
}