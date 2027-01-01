<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code;

use Ssaezba\DataModel\Code\Ada\AdaHelper;
use Ssaezba\DataModel\Code\Cpp\CppHelper;
use Ssaezba\DataModel\Code\Php\PhpHelper;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EOperation;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EStructuralElement;
use Ssaezba\DataModel\Model\MapCardinality;
use Ssaezba\DataModel\Model\Permission;
use Ssaezba\DataModel\Model\Visibility;

/**
 * Names of the access methods (accessors) that the generators write for the attributes and references of a type, and
 * the check of the clashes between them and the operations of the model.
 *
 * The generators of the three languages write the same set of accessors for a member, with a name that depends on
 * the language and that the annotations `with eData::get = "..."` can change:
 *
 * | Accessor | Written for                                                           | Default name (PHP, C++) |
 * |----------|-----------------------------------------------------------------------|-------------------------|
 * | get      | every member unless it is `writeonly`                                  | getName                 |
 * | find     | maps (unless `writeonly`)                                              | findInName              |
 * | set      | single members unless they are `readonly`                              | setName                 |
 * | add      | arrays and maps unless they are `readonly`                             | addToName               |
 * | remove   | arrays and maps unless they are `readonly`                             | removeFromName          |
 * | delete   | maps with a used index, unless they are `readonly`                     | deleteFromName          |
 * | unset    | every member unless it is `readonly`                                   | unsetName               |
 *
 * A member with `internal` visibility has no accessors. The names are the ones of `PhpHelper`, `CppHelper` and
 * `AdaHelper` (`getMethodName()`), which are the ones the generators use.
 */
final class AccessorNames
{
    public const Php = "php";
    public const Cpp = "c++";
    public const Ada = "ada";

    /** @var string[] */
    public const Languages = [self::Php, self::Cpp, self::Ada];

    private function __construct()
    {
    }

    /**
     * Accessors that are generated for a member, as accessor kind => method name in the language
     *
     * @return array<string, string> e.g. ['get' => 'getName', 'set' => 'setName', 'unset' => 'unsetName']
     */
    public static function for(EStructuralElement $member, string $language): array
    {
        if ($member->getVisibility() == Visibility::Internal) {
            return [];
        }
        $kinds = [];
        $cardinality = $member->getCardinality();
        $permission = $member->getPermissionKind();
        if ($permission != Permission::WriteOnly) {
            $kinds[] = "get";
            if ($cardinality->getKind() == CardinalityKind::Map) {
                $kinds[] = "find";
            }
        }
        if ($permission != Permission::ReadOnly) {
            if ($cardinality->getKind() == CardinalityKind::Single) {
                $kinds[] = "set";
            } else {
                $kinds[] = "add";
                $kinds[] = "remove";
                if ($cardinality instanceof MapCardinality && !empty($cardinality->getUsedIndex())) {
                    $kinds[] = "delete";
                }
            }
            $kinds[] = "unset";
        }
        $names = [];
        foreach ($kinds as $kind) {
            $names[$kind] = self::methodName($kind, $member, $language);
        }
        return $names;
    }

    /**
     * Name of the method that the generator of the language writes for an operation of the model
     */
    public static function operationName(EOperation $operation, string $language): string
    {
        return $language == self::Ada ? AdaHelper::getOperationName($operation) : $operation->getName();
    }

    /**
     * Searches the clashes between the operations declared in a type and the accessors of its members (the ones of
     * the type itself and, for classes, the inherited ones), and between the accessors of different members.
     * Ada is not case sensitive, so its names are compared in lower case.
     *
     * @return string[] a message for each clash (empty if there is none)
     */
    public static function clashes(EClassType|ERecordType $type): array
    {
        $messages = [];
        foreach (self::Languages as $language) {
            // name => description of who owns it
            $owners = [];
            foreach (self::members($type) as $member) {
                foreach (self::for($member, $language) as $kind => $name) {
                    $key = self::key($name, $language);
                    $description = "the '{$kind}' accessor '{$name}' of " . self::describe($member);
                    if (isset($owners[$key])) {
                        $messages[] = "In {$language}, {$description} has the same name as {$owners[$key]}";
                    } else {
                        $owners[$key] = $description;
                    }
                }
            }
            foreach ($type->getOperations() as $operation) {
                $name = self::operationName($operation, $language);
                if (isset($owners[self::key($name, $language)])) {
                    $messages[] = "In {$language}, operation '{$operation->getName()}' has the same name as "
                        . $owners[self::key($name, $language)];
                }
            }
        }
        return array_values(array_unique($messages));
    }

    private static function methodName(string $kind, EStructuralElement $member, string $language): string
    {
        return match ($language) {
            self::Php => PhpHelper::getMethodName($kind, $member),
            self::Cpp => CppHelper::getMethodName($kind, $member),
            self::Ada => AdaHelper::getMethodName($kind, $member),
            default => throw new \InvalidArgumentException("Unknown language '{$language}'"),
        };
    }

    private static function key(string $name, string $language): string
    {
        return $language == self::Ada ? strtolower($name) : $name;
    }

    private static function describe(EStructuralElement $member): string
    {
        $kind = $member instanceof EAttribute ? "attribute" : "reference";
        return "{$kind} '{$member->getName()}'";
    }

    /**
     * Members whose accessors are visible in the type: the inherited ones (farthest ancestor first) and its own
     *
     * @return EStructuralElement[]
     */
    private static function members(EClassType|ERecordType $type): array
    {
        $members = [];
        if ($type instanceof EClassType) {
            if (!is_null($parent = $type->getParentClass())) {
                $members = self::members($parent);
            }
            foreach ($type->getAttributes() as $attribute) {
                $members[] = $attribute;
            }
            foreach ($type->getReferences() as $reference) {
                $members[] = $reference;
            }
        } else {
            foreach ($type->getAttributes() as $attribute) {
                $members[] = $attribute;
            }
        }
        return $members;
    }
}
