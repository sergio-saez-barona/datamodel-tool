<?php

namespace ItiCps\Idmt\Support;

class Std
{
    const SEP = "::";

    const CorePackage = "ECore";

    // Type names
    const ENameBoolean = "EBoolean";
    const ENameInt = "EInt";
    const ENameFloat = "EFloat";
    const ENameDouble = "EDouble";
    const ENameString = "EString";
    const ENameClass = "EClass";

    // Type full names
    const EBoolean = self::CorePackage . self::SEP . self::ENameBoolean;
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