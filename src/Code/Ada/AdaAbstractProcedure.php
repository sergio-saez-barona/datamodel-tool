<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\PhpFastCode\Ada\AdaProcedure;
use Ssaezba\PhpFastCode\Facades\Buffer;

/**
 * Declaration of an abstract procedure: procedure Name (parameters) is abstract;
 */
class AdaAbstractProcedure extends AdaProcedure
{
    public function __construct(string $name)
    {
        parent::__construct($name, false);
    }

    public function dump(): void
    {
        Buffer::put("procedure {$this->name}", false);
        $this->putParameters();
        Buffer::put(" is abstract;");
    }
}
