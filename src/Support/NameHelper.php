<?php

namespace ItiCps\Idmt\Support;

use ItiCps\Utilities\Str;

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