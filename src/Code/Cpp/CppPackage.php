<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Cpp;
use Ssaezba\DataModel\Model\ClassifierKind;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EPackage;
use Ssaezba\AppSupport\Support\Facades\Log;

class CppPackage extends EPackage implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        Log::info("Generating C++ code for package '{$this->getFullName()}' ...");

        // Create include/ and src/ directories
        $root = CodeView::at("root");

        $includeDir = $root->getPlace("include", true);
        if (is_null($includeDir)) {
            $includeDir = $root->addDirectory("include");
        }
        CodeView::link($includeDir, "include");

        $srcDir = $root->getPlace("src", true);
        if (is_null($srcDir)) {
            $srcDir = $root->addDirectory("src");
        }
        CodeView::link($srcDir, "src");

        // Generate the package header with forward declarations and smart pointer typedefs
        $this->generatePackageHeader();

        // Generate code for each type
        foreach ($this->getTypes() as $type) {
            /** @var CodeEntityInterface $type */
            $type->generateCode();
        }
    }

    private function generatePackageHeader(): void
    {
        $packageName = CppHelper::getPackageHeaderName($this);

        $fileCode = CodeView::at("include")->addHfile($packageName, "hpp");
        CodeView::link($fileCode, "package-header");

        // Includes
        $includes = $fileCode->at("includes");
        $includes->addText("#include <cstdint>");
        $includes->addText("#include <memory>");
        $includes->addText("#include <map>");
        $includes->addText("#include <string>");
        $includes->addText("#include <vector>");

        // Forward declarations inside namespace
        $decls = $fileCode->at("decls");
        $nsCode = $decls->addNamespace(CppHelper::getNamespace($this));

        $nsCode->addCommentLine("Forward declarations");
        $nsCode->addEmptyLine();

        foreach ($this->getTypes() as $type) {
            $typeName = $type->getName();
            $ptrName = CppHelper::getPtrType($typeName);

            if ($type->getKind() == ClassifierKind::EnumType) {
                // An enumeration is an "enum class", it cannot be declared as a class
                $nsCode->addText("enum class {$typeName};");
                $nsCode->addEmptyLine();
                continue;
            }
            if ($type->getKind() == ClassifierKind::BasicType) {
                continue;
            }
            $nsCode->addText("class {$typeName};");
            $nsCode->addTypedef("std::shared_ptr<{$typeName}>", $ptrName);
            $nsCode->addEmptyLine();
        }
    }
}
