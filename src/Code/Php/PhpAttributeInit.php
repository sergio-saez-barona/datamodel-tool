<?php
/**
 * This file is part of ssaezba/datamodel-tool.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2023-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModel\Code\Php;

use Ssaezba\DataModel\Contracts\CodeEntityInterface;
use Ssaezba\DataModel\Facades\CodeView;
use Ssaezba\DataModel\Model\EAttributeInit;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpAttributeInit extends EAttributeInit implements CodeEntityInterface
{
    public function __construct()
    {
        parent::__construct();
    }

    public function generateCode(): void
    {
        $initCode = CodeView::at("init-code");

        $this->getExpression()->generateCode($initCode, "this", $this->getAttribute());
    }

}
