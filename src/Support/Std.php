<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Support;

class Std
{
    const SEP = "::";

    const CorePackage = "ECore";

    // Type names
    const ENameBoolean = "EBoolean";
    const ENameByte = "EByte";
    const ENameShort = "EShort";
    const ENameInt = "EInt";
    const ENameFloat = "EFloat";
    const ENameDouble = "EDouble";
    const ENameString = "EString";
    const ENameClass = "EClass";

    // Type full names
    const EBoolean = self::CorePackage . self::SEP . self::ENameBoolean;
    const EByte = self::CorePackage . self::SEP . self::ENameByte;
    const EShort = self::CorePackage . self::SEP . self::ENameShort;
    const EInt = self::CorePackage . self::SEP . self::ENameInt;
    const EFloat = self::CorePackage . self::SEP . self::ENameFloat;
    const EDouble = self::CorePackage . self::SEP . self::ENameDouble;
    const EString = self::CorePackage . self::SEP . self::ENameString;
    const EClass = self::CorePackage . self::SEP . self::ENameClass;

    // Fields
    const EId = "eId";
    const EType = "eType";
    const EContainer = "eContainer";
}