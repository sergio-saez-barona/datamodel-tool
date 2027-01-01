<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada;

use Ssaezba\PhpFastCode\Core\Node;
use Ssaezba\DataModel\Contracts\CodeExpressionInterface;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\ELiteralValue;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\LiteralKind;

class AdaLiteralValue extends ELiteralValue implements CodeExpressionInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        return match ($this->getLiteralKind()) {
            LiteralKind::Enumerate => $this->getEnumValue(),
            LiteralKind::String => '"' . $this->getLiteralValue() . '"',
            LiteralKind::Boolean => ucfirst($this->getLiteralValue()),
            default => $this->getLiteralValue(),
        };
    }

    private function getEnumValue(): string
    {
        /** @var EEnumType $enumType */
        $enumType = $this->getClassifier();
        $literal = $enumType->findInLiterals($this->getLiteralValue());

        return AdaHelper::getEnumIdentifier($literal);
    }

    public function generateCode(Node $code, string $target, EStructuralElement $element, bool $multiple = false): void
    {
        $methodName = AdaHelper::getMethodName(($multiple) ? "add" : "set", $element);
        $value = $this->getValue();
        $code->addSentence("{$target}.{$methodName} ({$value})");
    }
}
