<?php

namespace ItiCps\Idmt\Code\Ada;

use ItiCps\Code\Core\Node;
use ItiCps\Idmt\Contracts\CodeExpressionInterface;
use ItiCps\Idmt\Model\EClassType;
use ItiCps\Idmt\Model\EClassValue;
use ItiCps\Idmt\Model\EStructuralElement;
use ItiCps\Utilities\Str;

class AdaClassValue extends EClassValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        /** @var EClassType $classType */
        $classType = $this->getType()->getClassifier();
        $createName = "Create_" . Str::pascal($classType->getName());

        $fieldName = AdaHelper::getFieldName($element);

        // Inline reference: assign directly to the field
        $code->addSentence("{$target}.{$fieldName} := {$createName}");
    }
}
