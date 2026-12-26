<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EClassValue;
use Ssaezba\DataModel\Model\EStructuralElement;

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
