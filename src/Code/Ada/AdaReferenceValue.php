<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Model\EReferenceValue;

class AdaReferenceValue extends EReferenceValue implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        // Reference inline values in Ada are typically initialized in the constructor
        return "";
    }

    public function generateCode(): void
    {
        // TODO: Ada initialization code generation
    }
}
