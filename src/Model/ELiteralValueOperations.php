<?php

/**
 * @file ELiteralValueOperations.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 *
 * @brief
 *     ELiteralValue EClass user operations implementation
 */

namespace Ssaezba\DataModel\Model;

use Ssaezba\DataModel\Input\CdmlParser;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\AppSupport\Support\Facades\Log;

trait ELiteralValueOperations
{

    /* Operations */

    function getValue(): string
    {
        // It will be overwritten by the specific language implementation
        return $this->getLiteralValue();
    }

    /**
     * Operation generateText
     * @return string
     */
    function generateText(): string
    {
        if ($this->getLiteralKind() == LiteralKind::String) {
            return '"' . $this->getLiteralValue() . '"';
        }
        return $this->getLiteralValue();
    }

    /**
     * Operation semanticCheck
     */
    function semanticCheck(EClassifier $container): void
    {
        if ($container instanceof EBasicType) {
            $errorMessage = "";
            $literalKind = $this->getLiteralKind();
            switch ($container->getFullName()) {
                case Std::EFloat:
                case Std::EDouble:
                    if (!in_array($literalKind, [LiteralKind::Integer, LiteralKind::Decimal])) {
                        $errorMessage = "a numeric literal";
                    }
                    break;
                case Std::EString:
                    if ($literalKind != LiteralKind::String) {
                        $errorMessage = "a string literal";
                    }
                    break;
                case Std::EBoolean:
                    if ($literalKind != LiteralKind::Boolean) {
                        $errorMessage = "a boolean literal (true or false)";
                        $literalKind = LiteralKind::toString($literalKind);
                    }
                    break;
                // The rest are supposed to be integers
                default:
                    if ($literalKind != LiteralKind::Integer) {
                        $errorMessage = "an integer literal";
                    }
            }

            if (!empty($errorMessage)) {
                Log::backtrace();
                CdmlParser::error($this, "Field type '{$container->getFullName()}' expects $errorMessage.\n" .
                    "   Literal '{$this->getLiteralValue()} ($literalKind)' has been found");
            }
        } elseif ($container->getKind() == ClassifierKind::EnumType) {
            $value = $this->getLiteralValue();

            /** @var EEnumType $container */
            if (is_null($container->findInLiterals($value))) {
                CdmlParser::error($this, "Enum value '$value' not found in '{$container->getFullName()}'.\n" .
                    "   Type '{$container->getFullName()}' defined in " . $container->getLocationString(false));
            }

            // Enum literal classifier is unknown until assigned to a specific one
            $this->setClassifier($container);
        }

    }
}

