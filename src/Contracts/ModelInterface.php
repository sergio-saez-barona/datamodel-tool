<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Contracts;

use Ssaezba\DataModel\Model\ESpecification;

interface ModelInterface
{
    public function getSpec() : ESpecification;

    public function setSpec(ESpecification $spec): void;

    public function getRootModel(string $moduleName): ESpecification;

}