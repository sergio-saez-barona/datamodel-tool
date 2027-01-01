<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\ELiteralValue;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\LiteralKind;

class PhpLiteralValue extends ELiteralValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        switch ($this->getLiteralKind()) {
            case LiteralKind::Enumerate:
                /** @var EEnumType $enumType */
                $enumType = $this->getClassifier();
                $typeName = PhpHelper::getEnumName($enumType);
                $value = "{$typeName}::" . PhpHelper::getEnumIdentifier($enumType->findInLiterals($this->getLiteralValue()));
                break;
            case LiteralKind::String:
                $value = "'{$this->getLiteralValue()}'";
                break;
            default:
                $value = $this->getLiteralValue();
        }

        return $value;
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = PhpHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = $this->getValue();
        $code->addSentence("\${$target}->{$methodName}($value)");
    }

}
