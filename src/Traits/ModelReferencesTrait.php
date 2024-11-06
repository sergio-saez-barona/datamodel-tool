<?php


namespace ItiCps\Idmt\Traits;

use ItiCps\Idmt\Model\ExtensionSpec;

trait ModelReferencesTrait
{
    abstract protected function getExtensionSpec() : ?ExtensionSpec;

}