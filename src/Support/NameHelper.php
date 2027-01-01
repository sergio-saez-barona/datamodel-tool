<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Support;

use Ssaezba\AppSupport\Utilities\Str;

class NameHelper
{
    public static function namePath2SlugPath(string $path, string $separator = '/'): string
    {
        $output = [];
        foreach (explode('.', $path) as $part) {
            $output[] = Str::capsCase2Slug($part);
        }

        return implode($separator, $output);
    }

}