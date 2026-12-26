<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EClassValue;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\AppSupport\Utilities\Str;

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
