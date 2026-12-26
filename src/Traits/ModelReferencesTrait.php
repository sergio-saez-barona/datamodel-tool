<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Traits;

use Ssaezba\DataModel\Model\ESpecification;

trait ModelReferencesTrait
{
    abstract protected function getESpecification() : ?ESpecification;

}