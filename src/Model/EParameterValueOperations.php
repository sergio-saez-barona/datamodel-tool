<?php

/**
 * @file EParameterValueOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 */

namespace Ssaezba\DataModel\Model;

trait EParameterValueOperations
{
    // generateText () : EString 
    public function generateText(): string
    {
        return $this->getExpression()->generateText();
    }

}

