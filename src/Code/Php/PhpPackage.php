<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpMatch;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpPackage extends EPackage implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating code for package '{$this->getFullName()}' ...");

        // Generate Factory if package has serializable types and is not transient
        if (!$this->isTransient() && $this->hasSerializableTypes()) {
            $this->generateFactory();
        }

        // Process Types
        foreach ($this->getTypes() as $type) {
            $type->generateCode();
        }
    }

    /**
     * Checks if this package has at least one serializable ClassType
     */
    private function hasSerializableTypes(): bool
    {
        foreach ($this->getTypes() as $type) {
            if ($type instanceof EClassType && $type->isSerializable()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Generates the {PackageName}Factory class file.
     * Following the pattern from design section 5.1:
     * - The match creates objects directly inline
     * - setEId and addToContents are done once after the match
     * - No separate create{Tipo} methods
     */
    private function generateFactory(): void
    {
        $packageName = $this->getName();
        $namespace = PhpHelper::getNamespace($this);
        $factoryName = "{$packageName}Factory";
        $prefix = $this->getFullName();

        Log::info("Generating factory '{$factoryName}' for package '{$prefix}' ...");

        // Create file
        $fileCode = CodeView::at("root")->addFile($factoryName, $namespace);
        CodeView::link($fileCode, "factory-file");

        // Factory class extending EPackageFactory
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($factoryName);
        $classCode->setSuperclass("\\" . PhpHelper::CoreNamespace . "\\EPackageFactory");
        CodeView::link($classCode, "factory-class");

        // Constructor
        $constructor = $classCode->at("methods.public")->addMethod("__construct");
        $constructor->setVisibility("public");
        $constructor->addSentence("parent::__construct()");
        $constructor->addSentence("\$this->setPrefix('{$prefix}')");

        // create() method with match expression
        $createMethod = $classCode->at("methods.public")->addMethod("create");
        $createMethod->setVisibility("public");
        $createMethod->addParameter("typeName", "string");
        $createMethod->addParameter("eId", "string");
        $createMethod->setReturn("\\" . PhpHelper::CoreNamespace . "\\EClass");

        /** @var PhpMatch $matchCode */
        $matchCode = $createMethod->addMatch('$typeName', '$obj');
        $matchCode->setDefault("throw new \\RuntimeException(\"Unknown type: {\$typeName} in package {$prefix}\")");
        CodeView::link($matchCode, "factory-match");

        $createMethod->addSentence("\$obj->setEId(\$eId)");
        $createMethod->addSentence("return \$obj");

        // Auto-register this factory in the EFactoryRegistry (after the class)
        $fileCode->addEmptyLine();
        $fileCode->addCommentLine("Auto-register factory");
        $fileCode->addString("\\" . PhpHelper::CoreNamespace . "\\EFactoryRegistry::getInstance()->addToFactories(new {$factoryName}());");
    }
}
