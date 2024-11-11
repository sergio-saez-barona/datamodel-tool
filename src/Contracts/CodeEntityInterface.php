<?php

namespace ItiCps\Idmt\Contracts;

use ItiCps\Code\Core\View;

interface CodeEntityInterface
{
    public function generateCode(): void;

}