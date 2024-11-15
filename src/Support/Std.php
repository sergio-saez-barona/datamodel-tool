<?php

namespace ItiCps\Idmt\Support;

class Std
{
    const SEP = "::";

    const CorePackage = "ECore";

    const EString = self::CorePackage . self::SEP . "EString";
    const EClass = self::CorePackage . self::SEP . "EClass";

    const EId = "eId";
    const EType = "eType";
}