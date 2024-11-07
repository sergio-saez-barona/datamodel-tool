<?php


namespace ItiCps\Idmt\Traits;

use ItiCps\Idmt\Model\ESpecification;

trait ModelReferencesTrait
{
    abstract protected function getESpecification() : ?ESpecification;

}