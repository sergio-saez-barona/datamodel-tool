<?php

return [
    'imports' => [
        "ECore" => "core-types.cdml"
    ],
    'extensions' => [
        "eData" => "http://iti.es/ecore/ExtendedMetaData",
        "eCode" => "http://iti.es/ecore/GenModel",
        // Annotations of the RDF serialization (rdf) and of the model (cdml), see doc/CDML.md
        "rdf" => "http://www.w3.org/1999/02/22-rdf-syntax-ns#",
        "cdml" => "https://github.com/sergio-saez-barona/datamodel-tool/cdml",
    ]
];
