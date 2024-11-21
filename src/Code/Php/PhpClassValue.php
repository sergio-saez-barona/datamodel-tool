<?php

namespace ItiCps\Idmt\Code\Php;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EClassValue;
use ItiCps\Idmt\Model\EObjectValue;
use ItiCps\Idmt\Model\EStructuralElement;

class PhpClassValue extends EClassValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $member = PhpHelper::getMemberName($element);

        /** @var EClassType $classType */
        $classType = $this->getType()->getClassifier();
        $className = PhpHelper::getClassName($classType);

        // We are using $target, but it always be "this" for inline reference initialization
        $code->addSentence("\${$target}->{$member} = {$className}::create()");
    }
}
