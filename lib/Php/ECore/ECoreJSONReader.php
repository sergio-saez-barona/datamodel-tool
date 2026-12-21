<?php
/**
 * @file ECoreJSONReader.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace ECore;

class ECoreJSONReader
{
    public static function createEObject(array $json, array & $processedKeys): EClass
    {
        $eType = self::getEString($json, 'eType', true);
        $eId = self::getEString($json, 'eId', true);
        $obj = EFactoryRegistry::create($eType, $eId);
        $processedKeys[] = 'eType';
        $processedKeys[] = 'eId';

        return $obj;
    }
    
    public static function getEBoolean(array $json, string $field, bool $strict): bool
    {
        if (isset($json[$field])) {
            return (bool)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EBoolean");
        }

        return false; // default value for EBoolean
    }

    public static function getEByte(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EByte");
        }

        return 0; // default value for EByte
    }

    public static function getEUByte(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EUByte");
        }

        return 0; // default value for EUByte
    }

    public static function getEShort(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EShort");
        }

        return 0; // default value for EShort
    }

    public static function getEUShort(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EUShort");
        }

        return 0; // default value for EUShort
    }

    public static function getEInt(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EInt");
        }

        return 0; // default value for EInt
    }

    public static function getEUInt(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EUInt");
        }

        return 0; // default value for EUInt
    }

    public static function getELong(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for ELong");
        }

        return 0; // default value for ELong
    }

    public static function getEULong(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EULong");
        }

        return 0; // default value for EULong
    }

    public static function getEFloat(array $json, string $field, bool $strict): float
    {
        if (isset($json[$field])) {
            return (float)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EFloat");
        }

        return 0.0; // default value for EFloat
    }   

    public static function getEDouble(array $json, string $field, bool $strict): float
    {
        if (isset($json[$field])) {
            return (float)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EDouble");
        }

        return 0.0; // default value for EDouble
    }

    public static function getEString(array $json, string $field, bool $strict): string
    {
        if (isset($json[$field])) {
            return (string)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EString");
        }

        return ""; // default value for EString
    }
    
}

