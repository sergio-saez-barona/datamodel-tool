<?php


namespace Ssaezba\DataModel\Traits;

use Ssaezba\DataModel\Model\ESpecification;

trait ModelReferencesTrait
{
    abstract protected function getESpecification() : ?ESpecification;

}