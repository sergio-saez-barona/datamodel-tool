<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Dependencies;

/**
 * How a type uses another type. The values are bit flags: a dependency can have several uses.
 *
 * C++ and Ada need to know it (PHP does not): a parent type or a type used by value must be
 * complete in the declaration of the type, a type used through a pointer only needs a forward
 * declaration (C++) or a limited with clause (Ada), and a type used only in the implementation is
 * included in the .cpp file (C++) or in the package body (Ada).
 */
class DependencyUse
{
    /** Super type or implemented interface */
    const Parent = 1;
    /** Attribute, record member or native type used by value (records, enumerations, basic types, containers of values) */
    const Value = 2;
    /** Reference, containment or owner: used through a pointer (C++) or an access type (Ada) */
    const Reference = 4;
    /** Used in the implementation of the members, not in the declaration */
    const Implementation = 8;
    /** Used in the signature of an operation or accessor */
    const Signature = 16;
}
