<?php

namespace ItiCps\Idmt\Code\Ada\Json;

use ItiCps\Code\Core\View;
use ItiCps\Idmt\Contracts\CodeEntityInterface;
use ItiCps\Idmt\Model\ERecordType;

class AdaJsonRecordType extends ERecordType implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {

    }
}
