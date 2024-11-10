<?php

namespace ItiCps\Idmt\Contracts;

use ItiCps\Code\Core\View;

interface CodeClassInterface
{
    public function generateCode(): void;
}