<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Model\ReferenceResolution;
use Ssaezba\PhpFastCode\Php\PhpMethod;
/**
 * Code of the references with a resolution kind (volatile, lazy or remote) of a PhpReference.
 *
 * A deferred reference keeps, besides its normal member, the identifiers (eId or URI) of its objects as strings
 * (the member _xRef, or _xRefs for collections). The getter resolves them against the EResource of the owner:
 *
 * - lazy: the first access resolves the identifiers and keeps the objects
 * - volatile: every access resolves the identifiers again
 * - remote: like lazy, but the identifiers are URIs that the EResource obtains with its resolvers. They are kept
 *   after resolving them, and refreshX() loads the objects again
 */
trait PhpDeferredReferenceTrait
{
    private function isDeferred(): bool
    {
        return $this->getResolutionKind() != ReferenceResolution::Immediate && !$this->isDerived() && !$this->isRefinement();
    }
    private function isKind(int $kind): bool
    {
        return $this->isDeferred() && $this->getResolutionKind() == $kind;
    }
    private function isSingleCardinality(): bool
    {
        return $this->getCardinality()->getKind() == CardinalityKind::Single;
    }
    /**
     * Constant of the kind of resolution in the runtime, e.g. \Ssaezba\DataModelCore\EReferenceResolution::Lazy
     */
    private function kindConstant(): string
    {
        return "\\" . PhpHelper::CoreNamespace . "\\EReferenceResolution::" . ReferenceResolution::toIdent($this->getResolutionKind());
    }
    private function resourceClass(): string
    {
        return "\\" . PhpHelper::CoreNamespace . "\\EResource";
    }
    /**
     * The owner end of a bidirectional relationship links the other end when its objects are resolved, as its setter does
     */
    private function ownerLink(string $element): ?string
    {
        if ($this->getRelationKind() == ReferenceRelationship::Owner && !empty($target = $this->getTarget())) {
            $counterpart = $this->getTypeClass()->findReference($target);
            return "{$element}->" . PhpHelper::getMethodName("set", $counterpart) . "(\$this)";
        }
        return null;
    }
    private function resolveMethodName(): string
    {
        return PhpHelper::getMethodName("resolve", $this);
    }
    private function refreshMethodName(): string
    {
        return PhpHelper::getMethodName("refresh", $this);
    }
    /**
     * Members with the identifiers of the objects
     */
    private function generateDeferredMembers(): void
    {
        $members = CodeView::at("class.members");
        $refMember = PhpHelper::getRefMemberName($this);
        if ($this->isSingleCardinality()) {
            $members->addCommentLine("{$refMember}: " . ($this->isKind(ReferenceResolution::Remote) ? "URI" : "eId") . " of the object of " . $this->getName());
            $members->addMember($refMember, "string", "''")->setVisibility("private");
            return;
        }
        $members->addCommentLine("{$refMember}: identifiers of the objects of " . $this->getName());
        $members->addMember($refMember, "array", "[]")->setVisibility("private");
        if ($this->isKind(ReferenceResolution::Remote)) {
            $resolved = PhpHelper::getResolvedMemberName($this);
            $members->addCommentLine("{$resolved}: the objects of " . $this->getName() . " are loaded");
            $members->addMember($resolved, "bool", "true")->setVisibility("private");
        }
    }
    /**
     * Access methods to the identifiers, and the ones that resolve and refresh them
     */
    private function generateDeferredAccessMethods(): void
    {
        $refMember = PhpHelper::getRefMemberName($this);
        $memberName = PhpHelper::getMemberName($this);
        $kind = $this->kindConstant();
        $resource = $this->resourceClass();
        $remote = $this->isKind(ReferenceResolution::Remote);
        $refreshName = $this->refreshMethodName();
        if ($this->isSingleCardinality()) {
            $method = $this->createAccessMethod("ref", PhpHelper::getRefMethodName("get", $this), "Returns the identifier of the object in #{$memberName}");
            $method->setReturn("string");
            $method->addSentence("return \$this->{$refMember}");
            $method = $this->createAccessMethod("ref", PhpHelper::getRefMethodName("set", $this), "Sets the identifier of the object in #{$memberName}, that is resolved when it is needed");
            $method->addParameter("ref", "string");
            if ($this->getRelationKind() == ReferenceRelationship::Owner) {
                $this->addPreviousUnlink($method, "\$this->{$memberName}");
            }
            $method->addSentence("\$this->{$refMember} = \$ref");
            $method->addSentence("\$this->{$memberName} = null");
            if ($remote) {
                $method = $this->createAccessMethod("refresh", $refreshName, "Loads again the object in #{$memberName}");
                $ifCode = $method->addIf("\$this->{$refMember} !== ''");
                $ifCode->addSentence("\$this->{$memberName} = {$resource}::refresh(\$this, \$this->{$refMember})");
                if (($link = $this->ownerLink("\$this->{$memberName}")) !== null) {
                    $ifCode->addSentence($link);
                }
            }
            return;
        }
        $isMap = $this->getCardinality()->getKind() == CardinalityKind::Map;
        $method = $this->createAccessMethod("ref", PhpHelper::getRefMethodName("get", $this), "Returns the identifiers of the objects in #{$memberName}");
        $method->setReturn("array");
        $method->addSentence("return \$this->{$refMember}");
        $method = $this->createAccessMethod("ref", PhpHelper::getRefMethodName("add", $this), "Adds the identifier of an object to #{$memberName}, that is resolved when it is needed");
        $method->addParameter("ref", "string");
        if ($isMap) {
            $method->addParameter("_key", "string");
            $method->addSentence("\$this->{$refMember}[\$_key] = \$ref");
        } else {
            $method->addSentence("\$this->{$refMember}[] = \$ref");
        }
        if ($remote) {
            $method->addSentence("\$this->" . PhpHelper::getResolvedMemberName($this) . " = false");
        }
        if ($this->isKind(ReferenceResolution::Volatile)) {
            return;
        }
        // Resolves the identifiers that are pending
        $method = $this->createAccessMethod("resolve", $this->resolveMethodName(), "Resolves the identifiers pending in #{$memberName}");
        $method->setVisibility("private");
        $method->setPrefix("");
        if ($remote) {
            $resolved = PhpHelper::getResolvedMemberName($this);
            $ifCode = $method->addIf("!\$this->{$resolved}");
            $ifCode->addSentence("\$this->{$memberName} = {$resource}::resolveAll(\$this, \$this->{$refMember}, {$kind})");
            $ifCode->addSentence("\$this->{$resolved} = true");
            $this->addElementsLink($ifCode, $memberName);
            $method = $this->createAccessMethod("refresh", $refreshName, "Loads again the objects in #{$memberName}");
            $method->addSentence("\$this->{$memberName} = {$resource}::refreshAll(\$this, \$this->{$refMember})");
            $method->addSentence("\$this->" . PhpHelper::getResolvedMemberName($this) . " = true");
            $this->addElementsLink($method, $memberName);
        } else {
            $ifCode = $method->addIf("\$this->{$refMember} !== []");
            $forCode = $ifCode->addForEach("{$resource}::resolveAll(\$this, \$this->{$refMember}, {$kind})", "\$_key => \$_element");
            $forCode->addSentence($isMap ? "\$this->{$memberName}[\$_key] = \$_element" : "\$this->{$memberName}[] = \$_element");
            if (($link = $this->ownerLink("\$_element")) !== null) {
                $forCode->addSentence($link);
            }
            $ifCode->addSentence("\$this->{$refMember} = []");
        }
    }
    private function addElementsLink($code, string $memberName): void
    {
        if (($link = $this->ownerLink("\$_element")) !== null) {
            $code->addForEach("\$this->{$memberName}", "\$_element")->addSentence($link);
        }
    }
    /**
     * Unlinks the other end of the bidirectional relationship of the object that is replaced
     */
    private function addPreviousUnlink(PhpMethod $method, string $previousExpression): void
    {
        $target = $this->getTarget();
        if (empty($target)) {
            return;
        }
        $counterpart = $this->getTypeClass()->findReference($target);
        $method->addSentence("\$_previous = {$previousExpression}");
        $method->addIf("!is_null(\$_previous)")->addSentence("\$_previous->" . PhpHelper::getMethodName("unset", $counterpart) . "()");
    }
    /**
     * Body of the getter of a single reference
     */
    private function generateDeferredSingleGetter(PhpMethod $method): void
    {
        $memberName = PhpHelper::getMemberName($this);
        $refMember = PhpHelper::getRefMemberName($this);
        $condition = $this->isKind(ReferenceResolution::Volatile)
            ? "\$this->{$refMember} !== ''"
            : "\$this->{$memberName} === null && \$this->{$refMember} !== ''";
        $ifCode = $method->addIf($condition);
        $ifCode->addSentence("\$this->{$memberName} = {$this->resourceClass()}::resolve(\$this, \$this->{$refMember}, {$this->kindConstant()})");
        if (($link = $this->ownerLink("\$this->{$memberName}")) !== null) {
            $ifCode->addSentence($link);
        }
        $method->addSentence("return \$this->{$memberName}");
    }
    /**
     * Body of the getter of an array or a map
     */
    private function generateDeferredCollectionGetter(PhpMethod $method): void
    {
        $memberName = PhpHelper::getMemberName($this);
        if ($this->isKind(ReferenceResolution::Volatile)) {
            $refMember = PhpHelper::getRefMemberName($this);
            $method->addSentence("\$this->{$memberName} = {$this->resourceClass()}::resolveAll(\$this, \$this->{$refMember}, {$this->kindConstant()})");
            $this->addElementsLink($method, $memberName);
        } else {
            $method->addSentence("\$this->{$this->resolveMethodName()}()");
        }
        $method->addSentence("return \$this->{$memberName}");
    }
    /**
     * Body of the find method of a map
     */
    private function generateDeferredFind(PhpMethod $method, string $paramName): void
    {
        $memberName = PhpHelper::getMemberName($this);
        if (!$this->isKind(ReferenceResolution::Volatile)) {
            $method->addSentence("\$this->{$this->resolveMethodName()}()");
            $ifCode = $method->addIf("array_key_exists(\$$paramName, \$this->{$memberName})");
            $ifCode->addSentence("return \$this->{$memberName}[\$$paramName]");
            $ifCode->at("else")->addSentence("return null");
            return;
        }
        $refMember = PhpHelper::getRefMemberName($this);
        $ifCode = $method->addIf("array_key_exists(\$$paramName, \$this->{$refMember})");
        $ifCode->addSentence("\$_element = {$this->resourceClass()}::resolve(\$this, \$this->{$refMember}[\$$paramName], {$this->kindConstant()})");
        if (($link = $this->ownerLink("\$_element")) !== null) {
            $ifCode->addSentence($link);
        }
        $ifCode->addSentence("return \$_element");
        $ifCode->at("else")->addSentence("return null");
    }
    /**
     * Code of the setter of a single reference that updates the identifier before the object is assigned
     */
    private function generateDeferredSetterPrefix(PhpMethod $method, string $paramName): void
    {
        $refMember = PhpHelper::getRefMemberName($this);
        $value = match ($this->getResolutionKind()) {
            ReferenceResolution::Volatile => "\${$paramName}->getEId()",
            ReferenceResolution::Remote => "{$this->resourceClass()}::uriOf(\$this, \${$paramName})",
            default => null,
        };
        $method->addSentence("\$this->{$refMember} = " . ($value === null ? "''" : "(\${$paramName} === null) ? '' : {$value}"));
    }
    /**
     * Code of the unset method that clears the identifiers
     */
    private function generateDeferredUnset(PhpMethod $method): void
    {
        $refMember = PhpHelper::getRefMemberName($this);
        $method->addSentence("\$this->{$refMember} = " . ($this->isSingleCardinality() ? "''" : "[]"));
        if ($this->isKind(ReferenceResolution::Remote) && !$this->isSingleCardinality()) {
            $method->addSentence("\$this->" . PhpHelper::getResolvedMemberName($this) . " = true");
        }
    }
    /**
     * Code that starts the methods that add or remove elements of an array or a map
     */
    private function generateDeferredCollectionPrefix(PhpMethod $method): void
    {
        if (!$this->isKind(ReferenceResolution::Volatile)) {
            $method->addSentence("\$this->{$this->resolveMethodName()}()");
        }
    }
    /**
     * Assigns the new element of an array or map (and its identifier) in the method add
     */
    private function generateDeferredAdd(PhpMethod $method, string $paramName, ?string $keyName): void
    {
        $memberName = PhpHelper::getMemberName($this);
        $refMember = PhpHelper::getRefMemberName($this);
        $index = ($keyName === null) ? "[]" : "[\$$keyName]";
        if ($this->isKind(ReferenceResolution::Volatile)) {
            $method->addSentence("\$this->{$refMember}{$index} = \${$paramName}->getEId()");
            return;
        }
        if ($this->isKind(ReferenceResolution::Remote)) {
            $method->addSentence("\$this->{$refMember}{$index} = {$this->resourceClass()}::uriOf(\$this, \${$paramName})");
        }
        $method->addSentence("\$this->{$memberName}{$index} = \$$paramName");
    }
    /**
     * Body of the method remove of a map
     */
    private function generateDeferredRemoveByKey(PhpMethod $method): void
    {
        $memberName = PhpHelper::getMemberName($this);
        $refMember = PhpHelper::getRefMemberName($this);
        $volatile = $this->isKind(ReferenceResolution::Volatile);
        $this->generateDeferredCollectionPrefix($method);
        // A volatile reference keeps in its member the objects of the last access
        $ifCode = $method->addIf("array_key_exists(\$_key, \$this->" . ($volatile ? $refMember : $memberName) . ")");
        $this->addTargetUnlinkCode($ifCode, "\$this->{$memberName}[\$_key]", $volatile);
        $ifCode->addSentence("unset(\$this->{$memberName}[\$_key])");
        if (!$this->isKind(ReferenceResolution::Lazy)) {
            $ifCode->addSentence("unset(\$this->{$refMember}[\$_key])");
        }
    }
    /**
     * Body of the method remove of an array
     */
    private function generateDeferredRemoveByElement(PhpMethod $method, string $paramName): void
    {
        $memberName = PhpHelper::getMemberName($this);
        $refMember = PhpHelper::getRefMemberName($this);
        $this->generateDeferredCollectionPrefix($method);
        if ($this->isKind(ReferenceResolution::Volatile)) {
            $method->addSentence("\$_key = array_search(\${$paramName}->getEId(), \$this->{$refMember})");
        } else {
            $method->addSentence("\$_key = array_search(\${$paramName}, \$this->{$memberName})");
        }
        $ifCode = $method->addIf("\$_key !== false");
        $this->addTargetUnlinkCode($ifCode, "\${$paramName}");
        $ifCode->addSentence("unset(\$this->{$memberName}[\$_key])");
        if (!$this->isKind(ReferenceResolution::Lazy)) {
            $ifCode->addSentence("unset(\$this->{$refMember}[\$_key])");
        }
    }
}
