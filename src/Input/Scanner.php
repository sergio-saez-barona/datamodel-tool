<?php

/**
 * @file Scanner.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Ssaezba\DataModel\Input;

abstract class Scanner extends \Ssaezba\ParserSupport\ScannerBase
{
    protected array $symbols = [';', '{', '}', '.', ',', ':', '->', '=>', '->>', '(', ')', '=', '@', '[', ']', '<-', '::', '?', '..'];

    public function __construct()
    {
        parent::__construct($this->symbols);
    }

    protected function addExternalTokens(): void
    {
        // No external tokens defined 
    }

}

