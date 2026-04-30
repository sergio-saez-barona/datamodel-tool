<?php

namespace ItiCps\Idmt\Code\Cpp;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EClassValue;
use ItiCps\Idmt\Model\EStructuralElement;

class CppClassValue extends EClassValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $member = CppHelper::getMemberName($element);

        /** @var EClassType $classType */
        $classType = $this->getType()->getClassifier();
        $className = CppHelper::getClassName($classType);

        // Inline reference initialization: create and assign directly
        $code->addSentence("{$member} = {$className}::create()");
    }
}
