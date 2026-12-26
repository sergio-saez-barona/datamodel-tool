<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Contracts;

interface ParserInterface
{
    public function parseFile(string $file, bool $debug = false);
    public function parseString(string $string, bool $debug = false);
}