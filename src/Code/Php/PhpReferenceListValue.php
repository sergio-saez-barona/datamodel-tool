<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EReferenceListValue;
use ItiCps\Idmt\Model\EStructuralElement;

class PhpReferenceListValue extends EReferenceListValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        foreach ($this->getValues() as $expression) {
            $expression->generateCode($code, $target, $element, true);
        }
        $code->addEmptyLine();
    }
}
