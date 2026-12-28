<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpMatch;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\PhpFastCode\Php\PhpTrait;
use Ssaezba\DataModel\Contracts\CodeClassifierInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\ETypeReference;
use Ssaezba\DataModel\Model\ElementCardinality;
use Ssaezba\DataModel\Model\ParameterDirection;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\SingleCardinality;
use Ssaezba\DataModel\Model\TypeUsage;
use Ssaezba\DataModel\Support\Std;

class PhpClassType extends EClassType implements CodeClassifierInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        // Generate the file(s) and the class type inside
        $this->generateTypeCode();

        $this->generateConstructor();

        if (!$this->isSingleton()) {
            $this->generateCleanup();
        }

        $this->generateInitializationCode();

        if ($this->hasUserCode()) {
            $this->generateUserCode();
        }

        /** @var PhpAttribute $attribute */
        foreach ($this->getAttributes() as $attribute) {
            $attribute->generateCode();
        }

        /** @var PhpReference $reference */
        foreach ($this->getReferences() as $reference) {
            $reference->generateCode();
        }

        /** @var PhpOperation $operation */
        foreach ($this->getOperations() as $operation) {
            $operation->generateCode();
        }

        // Add factory creation method if serializable and not abstract
        if ($this->isSerializable() && !$this->isAbstract()) {
            $this->generateFactoryCode();
        }
    }

    private function generateTypeCode(): void
    {
        $typeName = PhpHelper::getClassName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        // Class file
        $fileCode = CodeView::at("root")->addFile($typeName, $namespace);
        CodeView::link($fileCode, "file");

        // CDML description comment
        $fileCode->addCommentBlock($this->generateText(false), true);

        // Class type
        /** @var PhpClass $classCode */
        $classCode = $fileCode->addClass($typeName);
        CodeView::link($classCode, "class");

        // Inheritance
        if ($this->getSuperType()) {
            $superClass = PhpHelper::getClassName($this->getParentClass());
            $superClass = ($this->getParentClass()->getPackage()->getFullName() == $this->getPackage()->getFullName())
                ? $superClass : "\\" . PhpHelper::getNamespace($this->getParentClass()->getPackage()) . "\\" . $superClass;
            $classCode->setSuperclass($superClass);
        }
        // Implemented interfaces (same rule as the superclass: qualified when they are in another package)
        /** @var ETypeReference $interfaceRef */
        foreach ($this->getInterfaces() as $interfaceRef) {
            $interface = $interfaceRef->getClassifier();
            if (is_null($interface)) {
                continue;
            }
            $interfaceName = ($interface->getPackage()->getFullName() == $this->getPackage()->getFullName())
                ? $interface->getName()
                : "\\" . PhpHelper::getNamespace($interface->getPackage()) . "\\" . $interface->getName();
            $classCode->addInterface($interfaceName);
        }

        // Flags
        $classCode->setAbstract($this->isAbstract());
        $classCode->setFinal($this->isFinal());

        // Include the operations trait if needed
        if ($this->hasUserCode()) {
            $classCode->addUse(PhpHelper::getTraitName($this));
            $classCode->addEmptyLine();
        }

        // EType constant, if needed
        if ($this->isSerializable()) {
            $members = $classCode->at("members");
            $members->addConst(Std::EType, $this->getClassifierEType(), false, true);
            $members->addEmptyLine();
        }
    }

    private function generateConstructor(): void
    {
        $methods = CodeView::at("class.methods");
        $className = PhpHelper::getClassName($this);

        // Singleton: add static instance member
        if ($this->isSingleton()) {
            $members = CodeView::at("class.members");
            $members->addString("private static ?{$className} \$_instance = null;");
            $members->addEmptyLine();
        }

        // Class constructor
        /** @var PhpMethod $methodCode */
        $methodCode = $methods->addMethod("__construct");

        // Parent code
        if ($this->isSerializable()) {
            $methodCode->setVisibility("protected");
            // EClass (and every serializable class) receives the eType in its constructor. By default,
            // the eType of the class, so the subclasses of the code generators (e.g. PhpClassType)
            // can call parent::__construct() and keep the eType of the model class
            $paramName = Std::EType;
            $methodCode->addParameter($paramName, "string", "self::" . Std::EType);
            $methodCode->addSentence("parent::__construct(\${$paramName})");
        } else {
            if ($this->isSingleton()) {
                $methodCode->setVisibility("private");
            } else {
                $methodCode->setVisibility("protected");
            }
            if ($this->getSuperType()) {
                $methodCode->addSentence("parent::__construct()");
            }
        }

        // Initialization code
        /** @var TextBlock $initCode */
        $initCode = $methodCode->addTextBlock();
        $initCode->setConditionalHeader(true);
        $initHeader = $initCode->getHeader();
        $initHeader->addEmptyLine();
        $initHeader->addCommentLine("Initialization code");

        CodeView::link($initCode, "init-code");

        // Singleton: getInstance() replaces create()
        if ($this->isSingleton()) {
            /** @var PhpMethod $getInstanceMethod */
            $getInstanceMethod = $methods->addMethod("getInstance");
            $getInstanceMethod->setVisibility("public");
            $getInstanceMethod->setStatic(true);
            $getInstanceMethod->setReturn($className);

            $ifCode = $getInstanceMethod->addIf("self::\$_instance === null");
            if ($this->isSerializable()) {
                $ifCode->addSentence("self::\$_instance = new {$className}(self::" . Std::EType . ")");
            } else {
                $ifCode->addSentence("self::\$_instance = new {$className}()");
            }
            $getInstanceMethod->addSentence("return self::\$_instance");
        } elseif (!$this->isAbstract()) {
            // Factory method (create) — only for non-singleton, non-abstract
            /** @var PhpMethod $methodCode */
            $methodCode = $methods->addMethod("create");
            $methodCode->setVisibility("public");
            $methodCode->setReturn($className)->setPrefix("static");

            if ($this->isSerializable()) {
                $methodCode->addSentence("return new {$className}(self::" . Std::EType . ")");
            } else {
                $methodCode->addSentence("return new {$className}()");
            }
        }
    }

    private function generateCleanup(): void
    {
        // Collect references by relationship kind
        $containmentRefs = [];
        $ownerRefs = [];
        $normalRefs = [];
        foreach ($this->getReferences() as $reference) {
            if ($reference->isDerived() || $reference->isRefinement()) {
                continue;
            }
            match ($reference->getRelationKind()) {
                ReferenceRelationship::Containment => $containmentRefs[] = $reference,
                ReferenceRelationship::Owner => $ownerRefs[] = $reference,
                default => $normalRefs[] = $reference,
            };
        }

        // Skip if there's nothing to clean
        if (empty($containmentRefs) && empty($ownerRefs) && empty($normalRefs)) {
            return;
        }

        $methods = CodeView::at("class.methods");

        $methods->addCommentBlock("Remove internal references recursively\nObjects are useless after this method has been invoked", true);

        /** @var PhpMethod $methodCode */
        $methodCode = $methods->addMethod("cleanup");
        $methodCode->setVisibility("public");

        // Call parent cleanup
        if ($this->getSuperType()) {
            $methodCode->addSentence("parent::cleanup()");
            $methodCode->addEmptyLine();
        }

        // Containment references: cleanup recursively
        foreach ($containmentRefs as $reference) {
            $memberName = PhpHelper::getMemberName($reference);
            $methodCode->addCommentLine("Cleanup {$reference->generateText()}");
            $this->addCleanupBlock($methodCode, $reference, "\$element->cleanup()");
        }

        // Owner references: unlink the other side if it has a target back to us
        foreach ($ownerRefs as $reference) {
            $target = $reference->getTarget();

            if (!empty($target)) {
                $counterpart = $reference->getTypeClass()->findReference($target);
                $unsetMethod = PhpHelper::getMethodName("unset", $counterpart);

                $methodCode->addCommentLine("Unlink {$reference->generateText()}");
                $this->addCleanupBlock($methodCode, $reference, "\$element->{$unsetMethod}()");
            } else {
                $methodCode->addCommentLine("Release {$reference->generateText()}");
                $this->addNullify($methodCode, $reference);
                $methodCode->addEmptyLine();
            }
        }

        // Normal references: just nullify
        if (!empty($normalRefs)) {
            $methodCode->addCommentLine("Release normal references");
            foreach ($normalRefs as $reference) {
                $this->addNullify($methodCode, $reference);
            }
        }
    }

    /**
     * Generates a cleanup block: iterates/checks the reference, executes an action, then nullifies
     */
    private function addCleanupBlock(PhpMethod $methodCode, PhpReference $reference, string $action): void
    {
        $memberName = PhpHelper::getMemberName($reference);

        if ($reference->getCardinality()->getKind() == CardinalityKind::Single) {
            $ifCode = $methodCode->addIf("\$this->{$memberName}");
            $ifCode->addSentence(str_replace('$element', "\$this->{$memberName}", $action));
            $ifCode->addSentence("\$this->{$memberName} = null");
        } else {
            $forCode = $methodCode->addForEach("\$this->{$memberName}", "\$element");
            $forCode->addSentence($action);
            $methodCode->addSentence("\$this->{$memberName} = []");
        }

        $methodCode->addEmptyLine();
    }

    /**
     * Generates a simple nullify: null for single, [] for collection
     */
    private function addNullify(PhpMethod $methodCode, PhpReference $reference): void
    {
        $memberName = PhpHelper::getMemberName($reference);

        if ($reference->getCardinality()->getKind() == CardinalityKind::Single) {
            $methodCode->addSentence("\$this->{$memberName} = null");
        } else {
            $methodCode->addSentence("\$this->{$memberName} = []");
        }
    }

    private function generateInitializationCode(): void
    {
        $initCode = CodeView::at("init-code");

        // Attribute initialization
        if (!empty($this->getAttributeInits())) {
            /** @var PhpAttributeInit $attributeInit */
            foreach ($this->getAttributeInits() as $attributeInit) {
                $attributeInit->generateCode();
            }
        }

        // Reference inline initialization
        foreach ($this->getReferences() as $reference) {
            if (!is_null($reference->getInitValue())) {
                $inlineValue = $reference->getInitValue()->getExpression();
                $inlineValue->generateCode($initCode, "this", $reference);
            }
        }

        // Reference initialization
        if (!empty($this->getReferenceInits())) {
            /** @var PhpReferenceInit $referenceInit */
            foreach ($this->getReferenceInits() as $referenceInit) {
                $referenceInit->generateCode();
            }
        }
    }

    private function generateUserCode(): void
    {
        $traitName = PhpHelper::getTraitName($this);
        $namespace = PhpHelper::getNamespace($this->getPackage());

        // Template of hand-written code: the header has no signature of generated code
        $fileCode = CodeView::at("root")->addFile($traitName, $namespace, "", true, false);
        CodeView::link($fileCode, "template");

        /** @var PhpTrait $traitCode */
        $traitCode = $fileCode->addTrait($traitName);
        CodeView::link($traitCode, "trait");
    }

    public function getTypeString(ElementCardinality $cardinality, int $use = TypeUsage::Member, int $direction = ParameterDirection::In): string
    {
        // Basic usage. Class Types are represented as objects, as expected
        $typeStr = PhpHelper::getClassName($this);

        // Cardinality modifications
        if ($cardinality instanceof SingleCardinality) {
            $typeStr = (!$cardinality->isRequired() or $use == TypeUsage::Member) ? "?{$typeStr}" : $typeStr;

            // In PHP objects does not require reference modifier when used as parameters
        } else { // array or map
            $typeStr = "array";

            // Array used as Parameter
            if ($use == TypeUsage::Parameter && $direction != ParameterDirection::In) {
                $typeStr .= "&";
            }
        }

        return $typeStr;
    }

    function getDefaultValue(ElementCardinality $cardinality): string
    {
        if ($cardinality->getKind() != CardinalityKind::Single) {
            return "[]";
        } else {
            return "null";
        }
    }

    /**
     * Adds this ClassType's creation arm to the package Factory match.
     * Only called if the type is serializable and not abstract.
     */
    private function generateFactoryCode(): void
    {
        $typeName = PhpHelper::getClassName($this);

        // Add arm to the match in the Factory's create() method
        /** @var PhpMatch $matchCode */
        $matchCode = CodeView::getPlace("factory-match", true);
        if ($matchCode !== null) {
            $matchCode->addMatchArm("'{$typeName}'", "{$typeName}::create()");
        }
    }

}
