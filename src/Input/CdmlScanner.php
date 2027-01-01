<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Input;

class CdmlScanner extends Scanner
{

    protected function init(): void
    {
        // Set the type of line and block comments. Defaults to ANSI C
        $this->setLineComment("//");
        $this->setBlockComment("/*", "*/");

        // Store temporarily the line and block comments for the comments handler
        $this->setStoreToken(Token::LINE_COMMENT, true);
        $this->setStoreToken(Token::BLOCK_COMMENT, true);
    }
}