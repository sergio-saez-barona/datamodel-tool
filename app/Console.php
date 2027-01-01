<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\App;

use Ssaezba\AppSupport\Console\Terminal;

class Console extends \Ssaezba\AppSupport\Console\Console
{
    public function showLogo(): void
    {
        Terminal::color(Terminal::Blue);
        echo <<<'EOT'
     _       _                            _      _       _              _
  __| | __ _| |_ __ _ _ __ ___   ___   __| | ___| |     | |_ ___   ___ | |
 / _` |/ _` | __/ _` | '_ ` _ \ / _ \ / _` |/ _ \ |_____| __/ _ \ / _ \| |
| (_| | (_| | || (_| | | | | | | (_) | (_| |  __/ |_____| || (_) | (_) | |
 \__,_|\__,_|\__\__,_|_| |_| |_|\___/ \__,_|\___|_|      \__\___/ \___/|_|
EOT;
        Terminal::reset();
        echo "\n\n";

    }

}