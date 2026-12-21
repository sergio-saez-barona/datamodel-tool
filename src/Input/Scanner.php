<?php

/**
 * @file Scanner.php
 * 
 * @author Sergio Sáez <ssaez@iti.es>
 * @author Cyber-Physical Systems Group
 * @author Instituto Tecnológico de Informática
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

