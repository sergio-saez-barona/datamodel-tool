<?php
/**
 * @file ECoreJSONWriter.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace ECore;

class ECoreJSONWriter
{
    public static function insertEClassFields(
        EClass $obj, array &$json, JSONSerializer $serializer): void
    {
        $json['eType'] = $obj->getEType();
        $json['eId'] = $obj->getEId();
    }

    public static function putEBoolean(array & $json, string $field, bool $value): void
    {
        $json[$field] = $value;
    }

    public static function addEBoolean(array & $json, bool $value): void
    {
        $json[] = $value;            
    }

    public static function putEByte(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEByte(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function addEUByte(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEUByte(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEShort(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEShort(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEUShort(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEUShort(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEInt(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEInt(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEUInt(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEUInt(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addELong(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putELong(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEULong(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEULong(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEFloat(array & $json, float $value): void
    {
        $json[] = $value;            
    }

    public static function putEFloat(array & $json, string $field, float $value): void
    {
        $json[$field] = $value;
    }

    public static function addEDouble(array & $json, float $value): void
    {
        $json[] = $value;            
    }

    public static function putEDouble(array & $json, string $field, float $value): void
    {
        $json[$field] = $value;
    }

    public static function addEString(array & $json, string $value): void
    {
        $json[] = $value;            
    }

    public static function putEString(array & $json, string $field, string $value): void
    {
        $json[$field] = $value;
    }

    public static function addEReference(array & $json, EClass $reference): void
    {
        $json[] = $reference->getEId();
    }

    public static function putEReference(array & $json, string $field, EClass $reference): void
    {
        $reference = $reference !== null ? $reference->getEId() : null;

        $json[$field] = $reference;
    }

    public static function addEObject(array & $json, EClass $object, JSONSerializer $serializer): void
    {
        $objectJSON = $object !== null ? $serializer->writeObject($object) : null;

        $json[] = $objectJSON;
    }

    public static function putEObject(array & $json, string $field, EClass $object, JSONSerializer $serializer): void
    {
        $objectJSON = $object !== null ? $serializer->writeObject($object) : null;

        $json[$field] = $objectJSON;
    }

    public static function putJSONArray(array & $json, string $field, array $value): void
    {
        $json[$field] = $value;
    }

    public static function addJSONObject(array & $json, array $value): void
    {
        $json[] = $value;
    }

    public static function putJSONObject(array & $json, string $field, array $value): void
    {
        $json[$field] = $value;
    }
}

