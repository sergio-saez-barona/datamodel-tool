<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Ada\JSON;

use Ssaezba\DataModel\Code\Ada\AdaHelper;
use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\CardinalityKind;
use Ssaezba\DataModel\Model\EAttribute;
use Ssaezba\DataModel\Model\EBasicType;
use Ssaezba\DataModel\Model\EClassifier;
use Ssaezba\DataModel\Model\EClassType;
use Ssaezba\DataModel\Model\EEnumType;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\DataModel\Model\ERecordType;
use Ssaezba\DataModel\Model\EReference;
use Ssaezba\DataModel\Model\ReferenceRelationship;
use Ssaezba\DataModel\Support\Std;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\AppSupport\Utilities\Str;
use Ssaezba\PhpFastCode\Core\TextBlock;

/**
 * JSON serialization of a package in Ada: the units <Pkg>.JSON_Writer and <Pkg>.JSON_Reader, which register
 * themselves in ECore.JSON_Serializer and ECore.JSON_Deserializer when they are elaborated. They have the
 * same structure as the PHP and C++ ones and use the hand-written helpers of ECore.JSON_Support of the Ada
 * runtime library (datamodel-core-ada)
 */
class AdaJSONPackage extends EPackage implements CodeEntityInterface
{
    private const Helpers = "ECore.JSON_Support";
    private const JSONValue = "GNATCOLL.JSON.JSON_Value";
    private const JSONArray = "GNATCOLL.JSON.JSON_Array";

    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating Ada JSON serialization for package '{$this->getFullName()}' ...");
        if ($this->isTransient() || empty($this->getSerializableClasses())) {
            Log::info("Package '{$this->getFullName()}' has no serializable types, skipping.");
            return;
        }
        AdaHelper::setCurrentPackage($this->getFullName());
        $this->generateWriter();
        $this->generateReader();
    }

    /** @return EClassType[] */
    private function getSerializableClasses(): array
    {
        return array_values(array_filter($this->getTypes(),
            fn($type) => $type instanceof EClassType && $type->isSerializable()));
    }

    /** @return EClassType[] the classes that can be instantiated (they have an eType constant) */
    private function getConcreteClasses(): array
    {
        return array_values(array_filter($this->getSerializableClasses(), fn($class) => !$class->isAbstract()));
    }

    /** @return ERecordType[] */
    private function getRecords(): array
    {
        return array_values(array_filter($this->getTypes(),
            fn($type) => $type instanceof ERecordType && !$type->isTransient()));
    }

    private static function getSerializableParent(EClassType $class): ?EClassType
    {
        $parent = $class->getParentClass();
        return ($parent !== null && $parent->getName() !== Std::ENameClass && $parent->isSerializable()) ? $parent : null;
    }

    private function unitName(string $suffix): string
    {
        return AdaHelper::getPackageName($this) . "." . $suffix;
    }

    /**
     * with clauses of the units of the types used by the serializable classes and the records
     */
    private function addTypeWiths(TextBlock $withs): void
    {
        $units = [];
        foreach (array_merge($this->getSerializableClasses(), $this->getRecords()) as $type) {
            $units[AdaHelper::getUnitName($type)] = true;
            $members = $type instanceof EClassType
                ? array_merge($type->getAttributes(), $type->getReferences()) : $type->getAttributes();
            foreach ($members as $member) {
                $classifier = $member->getType()->getClassifier();
                if (!$classifier instanceof EBasicType) {
                    $units[AdaHelper::getUnitName($classifier)] = true;
                }
            }
        }
        // The parent package (enumerations) is visible in its child units
        unset($units[AdaHelper::getPackageName($this)]);
        foreach (array_keys($units) as $unit) {
            $withs->addWith($unit);
        }
    }

    /**
     * Registration of an instance of the writer or reader when the unit is elaborated
     */
    private function addRegistration(TextBlock $body, string $type, string $init, string $register): void
    {
        $body->addCommentLine("Registers the instance (done when the package is elaborated)");
        $procedure = $body->addProcedure("Register", true);
        $procedure->at("decls")->addVarDecl("Instance", "constant {$type}_Access", "new {$type}_Type");
        $procedure->addSentence("Instance.{$init}");
        $procedure->addSentence("Instance.Set_Prefix (\"{$this->getFullName()}\")");
        $procedure->addSentence($register);
        $registered = $body->addFunction("Registered", true)->setReturn("Boolean");
        $registered->addSentence("Register");
        $registered->addSentence("return True");
        $body->addText("Is_Registered : constant Boolean := Registered with Unreferenced;");
    }

    /**
     * if / elsif chain on the eType of the classes that can be instantiated
     */
    private function addDispatch(TextBlock $code, callable $call): void
    {
        $first = true;
        foreach ($this->getConcreteClasses() as $class) {
            $constant = AdaHelper::getUnitName($class) . "." . Str::pascal($class->getName()) . "_E_Type";
            $code->addText(($first ? "if" : "elsif") . " E_Type = {$constant} then");
            $code->addTab();
            $code->addSentence($call($class));
            $code->addUntab();
            $first = false;
        }
        $code->addText($first ? "if True then" : "else");
        $code->addTab();
        $code->addSentence("raise Constraint_Error with \"Unknown eType: \" & E_Type");
        $code->addUntab();
        $code->addText("end if;");
    }

    private static function access(EClassType $class): string
    {
        return AdaHelper::getQualifiedAccessName($class);
    }

    // ---------------------------------------------------------------------------------------------------------
    // Writer
    // ---------------------------------------------------------------------------------------------------------

    private function generateWriter(): void
    {
        $unit = $this->unitName("JSON_Writer");
        $fileName = AdaHelper::getFileName($unit);
        $root = CodeView::at("root");
        $value = self::JSONValue;
        $serializer = "ECore.JSON_Serializer.JSON_Serializer_Access";
        // Spec
        $specFile = $root->addAdsFile($fileName);
        $withs = $specFile->at("withs");
        $withs->addWith("GNATCOLL.JSON");
        $withs->addWith("ECore.EClass");
        $withs->addWith("ECore.JSON_Serializer");
        $withs->addWith("ECore.JSON_Writer");
        $this->addTypeWiths($withs);
        $spec = $specFile->at("types")->addPackageSpec($unit);
        $spec->addCommentLine("JSON writer of the objects of package {$this->getFullName()}");
        $spec->addTypeDecl("Writer_Type", "new ECore.JSON_Writer.JSON_Writer_Type with null record");
        $spec->addTypeDecl("Writer_Access", "access all Writer_Type'Class");
        $spec->addEmptyLine();
        $spec->addCommentLine("Writes an object of the package");
        $spec->addText("overriding");
        $this->writeObjectSignature($spec->addFunction("Write_Object"));
        foreach ($this->getSerializableClasses() as $class) {
            $name = Str::pascal($class->getName());
            $spec->addCommentLine("Inserts the fields declared in {$class->getName()} (and its serializable parents)");
            $this->insertSignature($spec->addProcedure("Insert_{$name}_Fields"), $class);
        }
        foreach ($this->getRecords() as $record) {
            $spec->addCommentLine("Writes a record {$record->getName()}");
            $spec->addFunction("Write_" . Str::pascal($record->getName()) . "_Record")->setReturn($value)
                ->addParameter("Obj", AdaHelper::getUnitName($record) . "." . AdaHelper::getRecordName($record));
        }
        // Body
        $bodyFile = $root->addAdbFile($fileName);
        $bodyWiths = $bodyFile->at("withs");
        $bodyWiths->addWith("Ada.Strings.Unbounded");
        $bodyWiths->addWith(self::Helpers);
        $body = $bodyFile->at("code")->addPackageBody($unit);
        $body->addCommentLine("Writes an object of the package");
        $body->addText("overriding");
        $method = $body->addFunction("Write_Object", true);
        $this->writeObjectSignature($method);
        $decls = $method->at("decls");
        $decls->addText("pragma Unreferenced (Self);");
        $decls->addVarDecl("JSON", "constant {$value}", "GNATCOLL.JSON.Create_Object");
        $decls->addVarDecl("E_Type", "constant String", "Obj.Get_E_Type");
        $method->addSentence(self::Helpers . ".Insert_EClass_Fields (Obj, JSON, Serializer)");
        $this->addDispatch($method, fn($class) => "Insert_" . Str::pascal($class->getName()) .
            "_Fields (" . self::access($class) . " (Obj), JSON, Serializer)");
        $method->addSentence("return JSON");
        foreach ($this->getSerializableClasses() as $class) {
            $name = Str::pascal($class->getName());
            $body->addCommentLine("Inserts the fields declared in {$class->getName()} (and its serializable parents)");
            $method = $body->addProcedure("Insert_{$name}_Fields", true);
            $this->insertSignature($method, $class);
            $parent = self::getSerializableParent($class);
            if ($parent) {
                $method->addSentence("Insert_" . Str::pascal($parent->getName()) . "_Fields (" .
                    self::access($parent) . " (Obj), JSON, Serializer)");
            }
            $method->addCommentLine("Fields of {$class->getName()}");
            $references = array_filter($class->getReferences(), fn($reference) => self::isSerializedReference($reference));
            $attributes = array_filter($class->getAttributes(), fn($attribute) => !$attribute->isTransient());
            if (!$parent && !$this->usesSerializer($references)) {
                $method->at("decls")->addText("pragma Unreferenced (Serializer);");
            }
            if (empty($attributes) && empty($references) && !$parent) {
                $method->at("decls")->addText("pragma Unreferenced (Obj, JSON);");
                $method->addSentence("null");
            }
            foreach ($attributes as $attribute) {
                $this->writeAttribute($method, $attribute);
            }
            foreach ($references as $reference) {
                $this->writeReference($method, $reference);
            }
        }
        foreach ($this->getRecords() as $record) {
            $body->addCommentLine("Writes a record {$record->getName()}");
            $method = $body->addFunction("Write_" . Str::pascal($record->getName()) . "_Record", true)->setReturn($value);
            $method->addParameter("Obj", AdaHelper::getUnitName($record) . "." . AdaHelper::getRecordName($record));
            $method->at("decls")->addVarDecl("JSON", "constant {$value}", "GNATCOLL.JSON.Create_Object");
            foreach ($record->getAttributes() as $attribute) {
                if (!$attribute->isTransient()) {
                    $this->writeAttribute($method, $attribute, false);
                }
            }
            $method->addSentence("return JSON");
        }
        $this->addRegistration($body, "Writer", "Init_JSON_Writer",
            "ECore.JSON_Serializer.Get_Instance.Add_To_Writers (ECore.EWriter.EWriter_Access (Instance))");
        $bodyWiths->addWith("ECore.EWriter");
    }

    private function writeObjectSignature($method): void
    {
        $method->setReturn(self::JSONValue);
        $method->addParameter("Self", "Writer_Type", "in out");
        $method->addParameter("Obj", "ECore.EClass.EClass_Access");
        $method->addParameter("Serializer", "ECore.JSON_Serializer.JSON_Serializer_Access");
    }

    private function insertSignature($method, EClassType $class): void
    {
        $method->addParameter("Obj", self::access($class));
        $method->addParameter("JSON", self::JSONValue);
        $method->addParameter("Serializer", "ECore.JSON_Serializer.JSON_Serializer_Access");
    }

    private function usesSerializer(array $references): bool
    {
        foreach ($references as $reference) {
            if ($reference->getRelationKind() === ReferenceRelationship::Containment) {
                return true;
            }
        }
        // The parent fields are inserted with the serializer
        return false;
    }

    /**
     * Name of the container package (vectors or maps) of an attribute
     */
    private static function attributeContainer(EAttribute $attribute, bool $map): string
    {
        $classifier = $attribute->getType()->getClassifier();
        $unit = ($classifier instanceof EBasicType) ? AdaHelper::getCorePackageName() : AdaHelper::getUnitName($classifier);
        $name = $classifier->getName();
        return $unit . "." . ($map ? AdaHelper::getMapPackageName($name) : AdaHelper::getVectorPackageName($name));
    }

    /**
     * Expression of the value of an attribute converted to the value written in JSON, and the helper suffix
     *
     * @return array{0: string, 1: string}
     */
    private static function writeValue(EClassifier $classifier, string $value, bool $element): array
    {
        if ($classifier instanceof EEnumType) {
            return ["EString", AdaHelper::getUnitName($classifier) . ".To_String ({$value})"];
        }
        if ($classifier instanceof ERecordType) {
            return ["JSON_Object", "Write_" . Str::pascal($classifier->getName()) . "_Record ({$value})"];
        }
        // The elements of the containers of EString are Unbounded_String
        if ($element && AdaHelper::needsStringConversion($classifier)) {
            $value = "Ada.Strings.Unbounded.To_String ({$value})";
        }
        return [$classifier->getName(), $value];
    }

    private function writeAttribute(TextBlock $method, EAttribute $attribute, bool $tagged = true): void
    {
        $name = $attribute->getName();
        $getter = AdaHelper::getMethodName("get", $attribute);
        $value = $tagged ? "Obj.{$getter}" : AdaHelper::getUnitName($attribute->getContainer()) . ".{$getter} (Obj)";
        $classifier = $attribute->getType()->getClassifier();
        $helpers = self::Helpers;
        $local = Str::pascal($name);
        switch ($attribute->getCardinality()->getKind()) {
            case CardinalityKind::Single:
                [$suffix, $expression] = self::writeValue($classifier, $value, false);
                $method->addSentence("{$helpers}.Put_{$suffix} (JSON, \"{$name}\", {$expression})");
                break;
            case CardinalityKind::Array:
                [$suffix, $expression] = self::writeValue($classifier, "Element", true);
                $method->addText("declare");
                $method->addTab();
                $method->addText("{$local}_Items : " . self::JSONArray . ";");
                $method->addUntab();
                $method->addText("begin");
                $method->addTab();
                $method->addText("for Element of {$value} loop");
                $method->addTab();
                $method->addSentence("{$helpers}.Add_{$suffix} ({$local}_Items, {$expression})");
                $method->addUntab();
                $method->addText("end loop;");
                $method->addSentence("{$helpers}.Put_JSON_Array (JSON, \"{$name}\", {$local}_Items)");
                $method->addUntab();
                $method->addText("end;");
                break;
            case CardinalityKind::Map:
                $container = self::attributeContainer($attribute, true);
                [$suffix, $expression] = self::writeValue($classifier, "{$container}.Element (Position)", true);
                $method->addText("declare");
                $method->addTab();
                $method->addText("{$local}_Values : constant {$container}.Map := {$value};");
                $method->addText("{$local}_Map : constant " . self::JSONValue . " := GNATCOLL.JSON.Create_Object;");
                $method->addUntab();
                $method->addText("begin");
                $method->addTab();
                $method->addText("for Position in {$local}_Values.Iterate loop");
                $method->addTab();
                $method->addSentence("{$helpers}.Put_{$suffix} ({$local}_Map, {$container}.Key (Position), {$expression})");
                $method->addUntab();
                $method->addText("end loop;");
                $method->addSentence("{$helpers}.Put_JSON_Object (JSON, \"{$name}\", {$local}_Map)");
                $method->addUntab();
                $method->addText("end;");
                break;
        }
    }

    /**
     * Inverse references (normal with a target) and refinements are not serialized, as in PHP
     */
    private static function isSerializedReference(EReference $reference): bool
    {
        if ($reference->isTransient() || $reference->isRefinement()) {
            return false;
        }
        return !(!empty($reference->getTarget()) && $reference->getRelationKind() === ReferenceRelationship::Normal);
    }

    /**
     * Name of the container package of a reference (instantiated in the unit of the class that has it)
     */
    private static function referenceContainer(EReference $reference, bool $map): string
    {
        return AdaHelper::getUnitName($reference->getContainer()) . "." . AdaHelper::getMemberName($reference) .
            ($map ? "_Maps" : "_Vectors");
    }

    private function writeReference(TextBlock $method, EReference $reference): void
    {
        $name = $reference->getName();
        $value = "Obj." . AdaHelper::getMethodName("get", $reference);
        $containment = $reference->getRelationKind() === ReferenceRelationship::Containment;
        $helpers = self::Helpers;
        $local = Str::pascal($name);
        $toEClass = fn($expression) => "ECore.EClass.EClass_Access ({$expression})";
        switch ($reference->getCardinality()->getKind()) {
            case CardinalityKind::Single:
                $method->addSentence($containment
                    ? "{$helpers}.Put_EObject (JSON, \"{$name}\", " . $toEClass($value) . ", Serializer)"
                    : "{$helpers}.Put_EReference (JSON, \"{$name}\", " . $toEClass($value) . ")");
                break;
            case CardinalityKind::Array:
                $method->addText("declare");
                $method->addTab();
                $method->addText("{$local}_Items : " . self::JSONArray . ";");
                $method->addUntab();
                $method->addText("begin");
                $method->addTab();
                $method->addText("for Element of {$value} loop");
                $method->addTab();
                $method->addSentence($containment
                    ? "{$helpers}.Add_EObject ({$local}_Items, " . $toEClass("Element") . ", Serializer)"
                    : "{$helpers}.Add_EReference ({$local}_Items, " . $toEClass("Element") . ")");
                $method->addUntab();
                $method->addText("end loop;");
                $method->addSentence("{$helpers}.Put_JSON_Array (JSON, \"{$name}\", {$local}_Items)");
                $method->addUntab();
                $method->addText("end;");
                break;
            case CardinalityKind::Map:
                $container = self::referenceContainer($reference, true);
                $element = $toEClass("{$container}.Element (Position)");
                $method->addText("declare");
                $method->addTab();
                $method->addText("{$local}_Values : constant {$container}.Map := {$value};");
                $method->addText("{$local}_Map : constant " . self::JSONValue . " := GNATCOLL.JSON.Create_Object;");
                $method->addUntab();
                $method->addText("begin");
                $method->addTab();
                $method->addText("for Position in {$local}_Values.Iterate loop");
                $method->addTab();
                $method->addSentence($containment
                    ? "{$helpers}.Put_EObject ({$local}_Map, {$container}.Key (Position), {$element}, Serializer)"
                    : "{$helpers}.Put_EReference ({$local}_Map, {$container}.Key (Position), {$element})");
                $method->addUntab();
                $method->addText("end loop;");
                $method->addSentence("{$helpers}.Put_JSON_Object (JSON, \"{$name}\", {$local}_Map)");
                $method->addUntab();
                $method->addText("end;");
                break;
        }
    }

    // ---------------------------------------------------------------------------------------------------------
    // Reader
    // ---------------------------------------------------------------------------------------------------------

    private function generateReader(): void
    {
        $unit = $this->unitName("JSON_Reader");
        $fileName = AdaHelper::getFileName($unit);
        $root = CodeView::at("root");
        // Spec
        $specFile = $root->addAdsFile($fileName);
        $withs = $specFile->at("withs");
        $withs->addWith("GNATCOLL.JSON");
        $withs->addWith("ECore.EClass");
        $withs->addWith("ECore.EResource");
        $withs->addWith("ECore.JSON_Deserializer");
        $withs->addWith("ECore.JSON_Reader");
        $withs->addWith("ECore.JSON_Support");
        $this->addTypeWiths($withs);
        $spec = $specFile->at("types")->addPackageSpec($unit);
        $spec->addCommentLine("JSON reader of the objects of package {$this->getFullName()}");
        $spec->addTypeDecl("Reader_Type", "new ECore.JSON_Reader.JSON_Reader_Type with null record");
        $spec->addTypeDecl("Reader_Access", "access all Reader_Type'Class");
        $spec->addEmptyLine();
        $spec->addCommentLine("Reads an object of the package (its references are resolved later)");
        $spec->addText("overriding");
        $this->readObjectSignature($spec->addFunction("Read_Object"));
        $spec->addCommentLine("Resolves the references of an object that has been read");
        $spec->addText("overriding");
        $this->resolveSignature($spec->addProcedure("Resolve_References"), null);
        foreach ($this->getSerializableClasses() as $class) {
            $name = Str::pascal($class->getName());
            $spec->addCommentLine("Extracts the fields declared in {$class->getName()} (and its serializable parents)");
            $this->extractSignature($spec->addProcedure("Extract_{$name}_Fields"), $class);
            $spec->addCommentLine("Resolves the references declared in {$class->getName()} (and its serializable parents)");
            $this->resolveSignature($spec->addProcedure("Resolve_{$name}_References"), $class);
        }
        foreach ($this->getRecords() as $record) {
            $spec->addCommentLine("Reads a record {$record->getName()}");
            $spec->addFunction("Read_" . Str::pascal($record->getName()) . "_Record")
                ->setReturn(AdaHelper::getUnitName($record) . "." . AdaHelper::getRecordName($record))
                ->addParameter("Data", self::JSONValue);
        }
        // Body
        $bodyFile = $root->addAdbFile($fileName);
        $bodyWiths = $bodyFile->at("withs");
        $bodyWiths->addWith("Ada.Strings.Unbounded");
        $bodyWiths->addWith("ECore.EReader");
        $bodyWiths->addWith("ECore.Single_Reference");
        $bodyWiths->addWith("ECore.Array_References");
        $bodyWiths->addWith("ECore.Map_References");
        $body = $bodyFile->at("code")->addPackageBody($unit);
        $body->addText("use type GNATCOLL.JSON.JSON_Value_Type;");
        $body->addText("use type ECore.Single_Reference.Single_Reference_Access;");
        $body->addText("use type ECore.Array_References.Array_References_Access;");
        $body->addText("use type ECore.Map_References.Map_References_Access;");
        $body->addEmptyLine();
        $body->addCommentLine("Reads an object of the package (its references are resolved later)");
        $body->addText("overriding");
        $method = $body->addFunction("Read_Object", true);
        $this->readObjectSignature($method);
        $decls = $method->at("decls");
        $decls->addText("pragma Unreferenced (Self);");
        $decls->addVarDecl("Keys", self::Helpers . ".Key_List");
        $decls->addVarDecl("Obj", "constant ECore.EClass.EClass_Access", self::Helpers . ".Create_E_Object (Data, Keys)");
        $decls->addVarDecl("E_Type", "constant String", "Obj.Get_E_Type");
        $this->addDispatch($method, fn($class) => "Extract_" . Str::pascal($class->getName()) .
            "_Fields (" . self::access($class) . " (Obj), Data, Deserializer, Keys, Strict)");
        $if = $method->addIf("Strict");
        $if->addSentence(self::Helpers . ".Check_Unknown_Fields (Data, Keys)");
        $method->addSentence("return Obj");
        $body->addCommentLine("Resolves the references of an object that has been read");
        $body->addText("overriding");
        $method = $body->addProcedure("Resolve_References", true);
        $this->resolveSignature($method, null);
        $method->at("decls")->addText("pragma Unreferenced (Self);");
        $method->at("decls")->addVarDecl("E_Type", "constant String", "Obj.Get_E_Type");
        $this->addDispatch($method, fn($class) => "Resolve_" . Str::pascal($class->getName()) .
            "_References (" . self::access($class) . " (Obj), E_Resource, Deserializer)");
        foreach ($this->getSerializableClasses() as $class) {
            $name = Str::pascal($class->getName());
            $parent = self::getSerializableParent($class);
            $references = array_filter($class->getReferences(), fn($reference) => self::isSerializedReference($reference));
            $attributes = array_filter($class->getAttributes(), fn($attribute) => !$attribute->isTransient());
            $body->addCommentLine("Extracts the fields declared in {$class->getName()} (and its serializable parents)");
            $extract = $body->addProcedure("Extract_{$name}_Fields", true);
            $this->extractSignature($extract, $class);
            if ($parent) {
                $extract->addSentence("Extract_" . Str::pascal($parent->getName()) . "_Fields (" .
                    self::access($parent) . " (Obj), Data, Deserializer, Keys, Strict)");
            } elseif (empty($references)) {
                $extract->at("decls")->addText("pragma Unreferenced (Deserializer);");
            }
            if (!$parent && empty($attributes) && empty($references)) {
                $extract->at("decls")->addText("pragma Unreferenced (Obj, Data, Keys, Strict);");
                $extract->addSentence("null");
            }
            $extract->addCommentLine("Fields of {$class->getName()}");
            $body->addCommentLine("Resolves the references declared in {$class->getName()} (and its serializable parents)");
            $resolve = $body->addProcedure("Resolve_{$name}_References", true);
            $this->resolveSignature($resolve, $class);
            $resolved = array_filter($references, fn($reference) =>
                $reference->getRelationKind() !== ReferenceRelationship::Containment);
            if ($parent) {
                $resolve->addSentence("Resolve_" . Str::pascal($parent->getName()) . "_References (" .
                    self::access($parent) . " (Obj), E_Resource, Deserializer)");
            } else {
                $resolve->at("decls")->addText("pragma Unreferenced (E_Resource);");
                if (empty($resolved)) {
                    $resolve->at("decls")->addText("pragma Unreferenced (Obj, Deserializer);");
                    $resolve->addSentence("null");
                }
            }
            $resolve->addCommentLine("References of {$class->getName()}");
            foreach ($attributes as $attribute) {
                $this->readAttribute($extract, $attribute);
            }
            foreach ($references as $reference) {
                $this->readReference($extract, $resolve, $reference);
            }
        }
        foreach ($this->getRecords() as $record) {
            $recordType = AdaHelper::getUnitName($record) . "." . AdaHelper::getRecordName($record);
            $body->addCommentLine("Reads a record {$record->getName()}");
            $method = $body->addFunction("Read_" . Str::pascal($record->getName()) . "_Record", true)->setReturn($recordType);
            $method->addParameter("Data", self::JSONValue);
            $method->at("decls")->addVarDecl("Obj", $recordType);
            foreach ($record->getAttributes() as $attribute) {
                if (!$attribute->isTransient()) {
                    $this->readAttribute($method, $attribute, false);
                }
            }
            $method->addSentence("return Obj");
        }
        $this->addRegistration($body, "Reader", "Init_JSON_Reader",
            "ECore.JSON_Deserializer.Get_Instance.Add_To_Readers (ECore.EReader.EReader_Access (Instance))");
    }

    private function readObjectSignature($method): void
    {
        $method->setReturn("ECore.EClass.EClass_Access");
        $method->addParameter("Self", "Reader_Type", "in out");
        $method->addParameter("Data", self::JSONValue);
        $method->addParameter("Deserializer", "ECore.JSON_Deserializer.JSON_Deserializer_Access");
        $method->addParameter("Strict", "Boolean");
    }

    private function resolveSignature($method, ?EClassType $class): void
    {
        if (is_null($class)) {
            $method->addParameter("Self", "Reader_Type", "in out");
        }
        $method->addParameter("Obj", $class ? self::access($class) : "ECore.EClass.EClass_Access");
        $method->addParameter("E_Resource", "ECore.EResource.EResource_Access");
        $method->addParameter("Deserializer", "ECore.JSON_Deserializer.JSON_Deserializer_Access");
    }

    private function extractSignature($method, EClassType $class): void
    {
        $method->addParameter("Obj", self::access($class));
        $method->addParameter("Data", self::JSONValue);
        $method->addParameter("Deserializer", "ECore.JSON_Deserializer.JSON_Deserializer_Access");
        $method->addParameter("Keys", self::Helpers . ".Key_List", "in out");
        $method->addParameter("Strict", "Boolean");
    }

    /**
     * Expression that converts a JSON value to a value of the attribute type
     */
    private static function readValue(EClassifier $classifier, string $value): string
    {
        if ($classifier instanceof EEnumType) {
            return AdaHelper::getUnitName($classifier) . ".To_" . AdaHelper::getEnumName($classifier) .
                " (" . self::Helpers . ".To_EString ({$value}))";
        }
        if ($classifier instanceof ERecordType) {
            return "Read_" . Str::pascal($classifier->getName()) . "_Record ({$value})";
        }
        return self::Helpers . ".To_{$classifier->getName()} ({$value})";
    }

    /**
     * Statements run on each element of a JSON array (Element) or object (Name, Element)
     */
    private static function forEachElement(TextBlock $code, string $field, bool $map, string $statement, string $local): void
    {
        $code->addText("declare");
        $code->addTab();
        $code->addText("{$local}_Data : constant " . self::JSONValue . " := " . self::Helpers . ".Get_Field (Data, \"{$field}\");");
        if ($map) {
            $code->addText("procedure Add_{$local} (Name : String; Element : " . self::JSONValue . ") is");
            $code->addText("begin");
            $code->addTab();
            $code->addSentence($statement);
            $code->addUntab();
            $code->addText("end Add_{$local};");
        }
        $code->addUntab();
        $code->addText("begin");
        $code->addTab();
        if ($map) {
            $code->addText("if {$local}_Data.Kind = GNATCOLL.JSON.JSON_Object_Type then");
            $code->addTab();
            $code->addSentence("GNATCOLL.JSON.Map_JSON_Object ({$local}_Data, Add_{$local}'Access)");
        } else {
            $code->addText("if {$local}_Data.Kind = GNATCOLL.JSON.JSON_Array_Type then");
            $code->addTab();
            $code->addText("for Element of " . self::JSONArray . "'({$local}_Data.Get) loop");
            $code->addTab();
            $code->addSentence($statement);
            $code->addUntab();
            $code->addText("end loop;");
        }
        $code->addUntab();
        $code->addText("end if;");
        $code->addUntab();
        $code->addText("end;");
    }

    private function readAttribute(TextBlock $method, EAttribute $attribute, bool $tagged = true): void
    {
        $name = $attribute->getName();
        $classifier = $attribute->getType()->getClassifier();
        $setter = AdaHelper::getMethodName("set", $attribute);
        $adder = AdaHelper::getMethodName("add", $attribute);
        $unit = AdaHelper::getUnitName($attribute->getContainer());
        $call = fn($method, $arguments) => $tagged ? "Obj.{$method} ({$arguments})" : "{$unit}.{$method} (Obj, {$arguments})";
        $strict = $tagged ? "Strict" : "False";
        $local = Str::pascal($name);
        switch ($attribute->getCardinality()->getKind()) {
            case CardinalityKind::Single:
                if ($classifier instanceof EBasicType) {
                    $method->addSentence($call($setter, self::Helpers . ".Get_{$classifier->getName()} (Data, \"{$name}\", {$strict})"));
                } else {
                    $method->addText("declare");
                    $method->addTab();
                    $method->addText("{$local}_Data : constant " . self::JSONValue . " := " . self::Helpers .
                        ".Get_Field (Data, \"{$name}\");");
                    $method->addUntab();
                    $method->addText("begin");
                    $method->addTab();
                    $method->addText("if {$local}_Data.Kind /= GNATCOLL.JSON.JSON_Null_Type then");
                    $method->addTab();
                    $method->addSentence($call($setter, self::readValue($classifier, "{$local}_Data")));
                    $method->addUntab();
                    $method->addText("end if;");
                    $method->addUntab();
                    $method->addText("end;");
                }
                break;
            case CardinalityKind::Array:
                self::forEachElement($method, $name, false, $call($adder, self::readValue($classifier, "Element")), $local);
                break;
            case CardinalityKind::Map:
                self::forEachElement($method, $name, true, $call($adder, self::readValue($classifier, "Element") . ", Name"), $local);
                break;
        }
        if ($tagged) {
            $method->addSentence(self::Helpers . ".Add_Key (Keys, \"{$name}\")");
        }
    }

    private function readReference(TextBlock $extract, TextBlock $resolve, EReference $reference): void
    {
        $name = $reference->getName();
        $access = self::access($reference->getTypeClass());
        $setter = AdaHelper::getMethodName("set", $reference);
        $adder = AdaHelper::getMethodName("add", $reference);
        $containment = $reference->getRelationKind() === ReferenceRelationship::Containment;
        $key = "Obj.Get_EId & \"#{$name}\"";
        $local = Str::pascal($name);
        $helpers = self::Helpers;
        $resolveTarget = fn($eId) => "{$access} (Deserializer.Resolve_Reference ({$eId}, True))";
        switch ($reference->getCardinality()->getKind()) {
            case CardinalityKind::Single:
                $extract->addText("declare");
                $extract->addTab();
                $extract->addText("{$local}_Data : constant " . self::JSONValue . " := {$helpers}.Get_Field (Data, \"{$name}\");");
                $extract->addUntab();
                $extract->addText("begin");
                $extract->addTab();
                $extract->addText("if {$local}_Data.Kind /= GNATCOLL.JSON.JSON_Null_Type then");
                $extract->addTab();
                $extract->addSentence($containment
                    ? "Obj.{$setter} ({$access} (Deserializer.Read_Object ({$local}_Data, Strict)))"
                    : "Deserializer.Add_Single_Reference ({$key}, {$helpers}.To_EString ({$local}_Data))");
                $extract->addUntab();
                $extract->addText("end if;");
                $extract->addUntab();
                $extract->addText("end;");
                if (!$containment) {
                    $required = $reference->getCardinality()->isRequired() ? "True" : "False";
                    $resolve->addText("declare");
                    $resolve->addTab();
                    $resolve->addText("{$local}_Reference : constant ECore.Single_Reference.Single_Reference_Access :=");
                    $resolve->addText("  Deserializer.Get_Single_Reference ({$key}, {$required});");
                    $resolve->addUntab();
                    $resolve->addText("begin");
                    $resolve->addTab();
                    $resolve->addText("if {$local}_Reference /= null then");
                    $resolve->addTab();
                    $resolve->addSentence("Obj.{$setter} (" . $resolveTarget("{$local}_Reference.Get_Reference_Value") . ")");
                    $resolve->addUntab();
                    $resolve->addText("end if;");
                    $resolve->addUntab();
                    $resolve->addText("end;");
                }
                break;
            case CardinalityKind::Array:
                self::forEachElement($extract, $name, false, $containment
                    ? "Obj.{$adder} ({$access} (Deserializer.Read_Object (Element, Strict)))"
                    : "Deserializer.Add_Array_Reference ({$key}, {$helpers}.To_EString (Element))", $local);
                if (!$containment) {
                    // An empty collection has no pending references
                    $resolve->addText("declare");
                    $resolve->addTab();
                    $resolve->addText("{$local}_References : constant ECore.Array_References.Array_References_Access :=");
                    $resolve->addText("  Deserializer.Get_Array_References ({$key}, False);");
                    $resolve->addUntab();
                    $resolve->addText("begin");
                    $resolve->addTab();
                    $resolve->addText("if {$local}_References /= null then");
                    $resolve->addTab();
                    $resolve->addText("for Target_E_Id of {$local}_References.Get_Array_Reference_Values loop");
                    $resolve->addTab();
                    $resolve->addSentence("Obj.{$adder} (" . $resolveTarget("Ada.Strings.Unbounded.To_String (Target_E_Id)") . ")");
                    $resolve->addUntab();
                    $resolve->addText("end loop;");
                    $resolve->addUntab();
                    $resolve->addText("end if;");
                    $resolve->addUntab();
                    $resolve->addText("end;");
                }
                break;
            case CardinalityKind::Map:
                self::forEachElement($extract, $name, true, $containment
                    ? "Obj.{$adder} ({$access} (Deserializer.Read_Object (Element, Strict)), Name)"
                    : "Deserializer.Add_Map_Reference ({$key}, Name, {$helpers}.To_EString (Element))", $local);
                if (!$containment) {
                    $resolve->addText("declare");
                    $resolve->addTab();
                    $resolve->addText("{$local}_References : constant ECore.Map_References.Map_References_Access :=");
                    $resolve->addText("  Deserializer.Get_Map_References ({$key}, False);");
                    $resolve->addUntab();
                    $resolve->addText("begin");
                    $resolve->addTab();
                    $resolve->addText("if {$local}_References /= null then");
                    $resolve->addTab();
                    $resolve->addText("declare");
                    $resolve->addTab();
                    $resolve->addText("{$local}_Values : constant ECore.EString_Maps.Map := {$local}_References.Get_Map_Reference_Values;");
                    $resolve->addUntab();
                    $resolve->addText("begin");
                    $resolve->addTab();
                    $resolve->addText("for Position in {$local}_Values.Iterate loop");
                    $resolve->addTab();
                    $resolve->addSentence("Obj.{$adder} (" . $resolveTarget("Ada.Strings.Unbounded.To_String (ECore.EString_Maps.Element (Position))") .
                        ", ECore.EString_Maps.Key (Position))");
                    $resolve->addUntab();
                    $resolve->addText("end loop;");
                    $resolve->addUntab();
                    $resolve->addText("end;");
                    $resolve->addUntab();
                    $resolve->addText("end if;");
                    $resolve->addUntab();
                    $resolve->addText("end;");
                }
                break;
        }
        $extract->addSentence("{$helpers}.Add_Key (Keys, \"{$name}\")");
    }
}
