<?php
/*
 * test
 * @file: Condole.php
 * @author: ssaez
 */

namespace App;

use ItiCps\Console\Terminal;

class Console extends \ItiCps\Console\Console
{
    public function showLogo(): void
    {
        Terminal::color(Terminal::Blue);
        echo <<<EOT
 _ _   _       _       _                            _      _   _              _ 
(_) |_(_)   __| | __ _| |_ __ _ _ __ ___   ___   __| | ___| | | |_ ___   ___ | |
| | __| |  / _` |/ _` | __/ _` | '_ ` _ \ / _ \ / _` |/ _ \ | | __/ _ \ / _ \| |
| | |_| | | (_| | (_| | || (_| | | | | | | (_) | (_| |  __/ | | || (_) | (_) | |
|_|\__|_|  \__,_|\__,_|\__\__,_|_| |_| |_|\___/ \__,_|\___|_|  \__\___/ \___/|_|
                                                                                
EOT;
        Terminal::reset();
        echo "\n\n";

    }

}