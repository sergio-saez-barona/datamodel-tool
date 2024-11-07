<?php

namespace ItiCps\Idmt\Input;

use ItiCps\Idmt\Model\ESpecification;
use ItiCps\Idmt\Providers\ModelSpec;
use ItiCps\Input\Parser\ScannerBase;
use ItiCps\Input\Parser\TokenBase;
use ItiCps\Support\Facades\Config;

class IdmlParser extends Parser
{
    use IdmlCheckCode;

    private ?ModelSpec $model = null;

    /** @var string[] $imports */
    protected array $imports = [];
    /** @var string[] $fileImports */
    protected array $fileImports = [];

    /** @var ?ESpecification[] $includes */
    protected array $includes = [];
    /** @var string[] $fileIncludes */
    protected array $fileIncludes = [];

    protected array $coreValues = [];

    private string $lastDocString = "";

    protected function init(): void
    {
        // These arrays are file specific, so they have to be initialised
        $this->fileImports = [];
        $this->fileIncludes = [];
        $this->ruleStack = [];

        // To avoid recursive inclusion
        $this->includes[$this->filename] = null;

        $this->coreValues = Config::load("core-types")["values"];

        // Add handler for retrieving doc strings
        $this->getStream()->setTokenHandler(Token::LINE_COMMENT, [$this, "lineCommentHandler"]);
        $this->getStream()->setTokenHandler(Token::BLOCK_COMMENT, [$this, "blockCommentHandler"]);
        $this->getStream()->setIgnoreNotStored(true);
    }

    protected function getScanner(): ScannerBase
    {
        if (is_null($this->scanner)) {
            $this->scanner = new IdmlScanner();
        }

        return $this->scanner;
    }

    public function getModel(): ?ModelSpec
    {
        return $this->model;
    }

    /*--- DOC STRING MANAGEMENT ---*/

    public function lineCommentHandler(TokenBase $token): void
    {
        $this->lastDocString = "";
        if (str_starts_with($token->value, "*<")) {
            // Change previous comment
            $docString = trim(substr($token->value, 2));
            if (!is_null($this->currentMember)) {
                $prevDoc = $this->currentMember->getDescription();
                $this->currentMember->setDescription(trim("{$prevDoc}\n{$docString}"));
            }
        } elseif (str_starts_with($token->value, "*")) {
            // Doc comment
            $this->lastDocString = trim(substr($token->value, 1));
        }
    }

    public function blockCommentHandler(TokenBase $token): void
    {
        $this->lastDocString = "";
        if (str_starts_with($token->value, "*")) {
            // Doc comment
            $docString = substr($token->value, 1);
            $docString = preg_replace('/\h*\v\h*\*/', "\n", $docString);
            $this->lastDocString = trim($docString);
        }
    }

    public function getLastDocString(): string
    {
        // Reading the doc string consumes it
        $str = $this->lastDocString;
        $this->lastDocString = "";

        return $str;
    }

}