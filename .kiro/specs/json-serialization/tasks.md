# Plan de Implementación: Serialización JSON

## Visión general

Este plan implementa la generación de código de serialización/deserialización JSON para el `cdt-datamodel-tool`. Se trabaja en dos ejes: (1) añadir la generación de `{Paquete}Factory` al pipeline del modelo base, y (2) implementar el pipeline de serialización JSON (Writer/Reader) como un segundo pipeline independiente. Se empieza por PHP como lenguaje de referencia, luego C++ y Ada.

**Nota:** Las clases de la librería Core (`FactoryRegistry`, `JSONSerializer`, `JSONDeserializer`) NO se implementan aquí — se mantienen manualmente en `lib/{Lang}/Core/`.

## Tareas

- [x] 1. Integración del comando `--serialize` y registro en configuración
  - [x] 1.1 Añadir la opción `--serialize <format>` a `GenerateCommand`
    - Modificar `app/Commands/GenerateCommand.php` para aceptar una opción `--serialize` con valor string (e.g., `json`)
    - Modificar `execute()` para que, cuando se pase `--serialize`, busque `"serializer.{lang}.{format}"` en `config/app.php#classes`, aplique su `updateFactory()` en lugar de `"factory.{lang}"`, y ejecute la generación
    - Sin `--serialize`, el comportamiento actual no cambia (Pipeline 1)
    - _Requisitos: 1.1, 1.2, 10.1, 10.2, 10.3_

  - [x] 1.2 Registrar las factorías de serialización JSON en `config/app.php`
    - Añadir las entradas `"serializer.php.json"`, `"serializer.c++.json"` y `"serializer.ada.json"` en la sección `classes` de `config/app.php`, apuntando a las clases `PhpJsonCodeFactory`, `CppJsonCodeFactory` y `AdaJsonCodeFactory` respectivamente
    - _Requisitos: 10.1, 10.2, 10.3_

  - [ ]* 1.3 Escribir tests unitarios para la lógica del comando `--serialize`
    - Verificar que sin `--serialize` se usa el pipeline normal
    - Verificar que con `--serialize json` se resuelve la CodeFactory correcta
    - Verificar que con un formato no soportado se produce un error
    - _Requisitos: 1.1, 1.2_

- [x] 2. Pipeline 1 — Generación de `{Paquete}Factory` (PHP)
  - [x] 2.1 Modificar `PhpPackage::generateCode()` para crear el fichero de la Factory
    - En `PhpPackage::generateCode()`, si el paquete no es transient y tiene al menos un ClassType_Serializable, crear un fichero PHP con la clase `{NombrePaquete}Factory` que extienda `Ssaezba\DataModelCore\EPackageFactory`
    - El constructor debe llamar a `parent::__construct()` y establecer el prefijo via `$this->setPrefix('{prefijo.completo}')` (e.g., `'Basic.Example'`)
    - Generar el método `create(string $typeName, string $eId, EResource $eResource): EClass` con un `match` vacío inicialmente (los ClassTypes añadirán sus entradas)
    - Crear los places necesarios en el fichero para que cada ClassType pueda insertar su código
    - Omitir paquetes transient y paquetes sin ClassType_Serializables
    - _Requisitos: 12.1, 12.3, 12.4, 12.5_

  - [x] 2.2 Modificar `PhpClassType::generateCode()` para añadir código a la Factory
    - En `PhpClassType::generateCode()`, si el ClassType es serializable y no es transient, insertar en la Factory del paquete:
      - Una entrada en el `match` del método `create()` que mapee el nombre del tipo a `self::create{Tipo}($eId, $eResource)`
      - Un método estático `create{Tipo}(string $eId, EResource $eResource): {Tipo}` que invoque `{Tipo}::create()`, asigne `eId` via `setEId()`, y registre en `eResource` via `addToContents()`
    - _Requisitos: 12.2, 12.6_

  - [ ]* 2.3 Escribir tests unitarios para la generación de `PhpFactory`
    - Verificar que se genera la clase Factory con el prefijo correcto
    - Verificar que se genera un método `create{Tipo}` por cada ClassType_Serializable
    - Verificar que los paquetes transient no generan Factory
    - _Requisitos: 12.1, 12.5_

- [ ] 3. Checkpoint — Verificar Pipeline 1 con Factory
  - Asegurar que todos los tests pasan y que la generación del modelo + Factory funciona correctamente con `examples/basic-2/example.cdml`. Preguntar al usuario si surgen dudas.

- [x] 4. Pipeline 2 — Generación del Writer JSON (PHP)
  - [x] 4.1 Implementar `PhpJsonPackage::generateCode()` para crear ficheros Writer y Reader
    - Generar un fichero `{NombrePaquete}JSONWriter.php` con la clase `{NombrePaquete}JSONWriter` en el namespace del paquete
    - Generar un fichero `{NombrePaquete}JSONReader.php` con la clase `{NombrePaquete}JSONReader` en el namespace del paquete
    - Crear los places necesarios (e.g., `writer.methods`, `reader.methods`) para que las clases derivadas inserten su código
    - Omitir paquetes transient
    - _Requisitos: 1.1, 1.3, 1.4, 11.2_

  - [x] 4.2 Implementar `PhpJsonClassType::generateCode()` — métodos del Writer
    - Para cada ClassType_Serializable no transient, generar en el Writer:
      - Método estático `insertBarFields($obj, &$json, $serializer)` que inserta SOLO los campos propios del tipo
      - Si el tipo hereda de otro ClassType_Serializable, la primera línea delega a `insert{Padre}Fields` (cross-package si es necesario via el Writer del paquete padre)
    - Generar el método estático `writeObject($obj, $serializer)` que crea el array JSON con `eType`/`eId` y despacha al `insert{Tipo}Fields` correcto según `$obj->getEType()`
    - Generar el método estático `write($obj, $serializer)` que llama a `writeObject` y convierte a JSON string
    - Omitir ClassTypes transient y ClassTypes que heredan de transient
    - _Requisitos: 2.1, 2.2, 2.3, 2.4, 2.5, 11.1, 11.3_

  - [x] 4.3 Implementar `PhpJsonAttribute::generateCode()` — serialización de atributos
    - Para cada Atributo_Serializable (no transient), insertar en el método `insert{Tipo}Fields` del Writer la línea que serializa el atributo según su tipo:
      - BasicType: `$json['nombre'] = $obj->getNombre()`
      - EnumType: `$json['nombre'] = {EnumClass}::toString($obj->getNombre())`
      - RecordType: `$json['nombre'] = self::write{RecordType}Record($obj->getNombre())`
    - Manejar cardinalidades: Single, Optional (?), Array ([]), Map ({})
    - Para arrays de RecordType/EnumType, iterar y serializar cada elemento
    - Para maps, iterar claves y serializar cada valor
    - _Requisitos: 2.1, 4.1, 5.1, 5.2, 5.3, 5.4, 6.1, 7.1, 7.2, 7.3, 8.1, 8.2_

  - [x] 4.4 Implementar `PhpJsonReference::generateCode()` — serialización de referencias
    - Para cada Referencia_Serializable (no transient), insertar en el método `insert{Tipo}Fields` del Writer:
      - Containment: serializar inline via `$serializer->writeObject($ref)`
      - Owner / Normal sin target: serializar como `$ref->getEId()`
      - Inversa (Normal con target): OMITIR (no generar código)
    - Manejar cardinalidades: Single, Optional (?), Array ([]), Map ({})
    - Para containment con cardinalidad Array/Map, iterar y serializar cada elemento inline
    - Para no-containment con cardinalidad Array/Map, iterar y serializar cada eId
    - _Requisitos: 2.6, 2.7, 9.1, 9.2, 9.3, 9.4, 7.1, 7.2_

  - [x] 4.5 Implementar `PhpJsonRecordType::generateCode()` — serialización de RecordTypes
    - Para cada RecordType, generar en el Writer un método estático `write{NombreRecordType}Record($obj)` que crea un array JSON con todos los atributos del RecordType
    - Manejar RecordTypes anidados (atributo cuyo tipo es otro RecordType)
    - _Requisitos: 4.1, 4.3_

  - [x] 4.6 Implementar `PhpJsonEnumType::generateCode()` — serialización de enumerados
    - Verificar que la serialización de enumerados usa `{EnumClass}::toString()` para obtener el label
    - Este código se genera principalmente desde `PhpJsonAttribute`, pero `PhpJsonEnumType` puede generar helpers si es necesario
    - _Requisitos: 6.1_

  - [x] 4.7 Implementar `PhpJsonBasicType::generateCode()` — serialización de tipos básicos
    - Verificar que los tipos básicos se serializan correctamente según el mapeo: EBoolean→boolean, enteros→number, decimales→number, EString→string
    - Este código se genera principalmente desde `PhpJsonAttribute`, pero `PhpJsonBasicType` puede generar helpers si es necesario
    - _Requisitos: 5.1, 5.2, 5.3, 5.4_

  - [ ]* 4.8 Escribir tests unitarios para el Writer PHP generado
    - Generar código para `examples/basic-2/example.cdml` con `--serialize json`
    - Verificar que se generan los ficheros `ExampleJSONWriter.php` y `ExampleJSONReader.php`
    - Verificar que el Writer genera JSON con la estructura esperada para Bar, Baz, Qux
    - Verificar el orden canónico de claves (eType, eId, heredados, propios)
    - Verificar la omisión de referencias inversas
    - _Requisitos: 1.1, 1.3, 1.4, 2.1, 8.1, 8.2, 9.3, 9.4_

- [ ] 5. Checkpoint — Verificar Writer JSON PHP
  - Asegurar que todos los tests pasan y que el Writer genera JSON correcto para el modelo de ejemplo. Preguntar al usuario si surgen dudas.

- [x] 6. Pipeline 2 — Generación del Reader JSON (PHP)
  - [x] 6.1 Implementar `PhpJsonClassType` — métodos del Reader (extract*Fields)
    - Para cada ClassType_Serializable no transient, generar en el Reader:
      - Método estático `extractBarFields($obj, $data, $deserializer, &$processedKeys, $strict)` que lee SOLO los campos propios del tipo desde el array JSON
      - Si el tipo hereda, la primera línea delega a `extract{Padre}Fields`
    - Generar el método estático `readObject($data, $deserializer, $strict)` que lee `eType`/`eId`, crea el objeto via `$deserializer->getRegistry()->create()`, y despacha al `extract{Tipo}Fields` correcto
    - Incluir validación de campos desconocidos en modo estricto (comparar claves JSON con `$processedKeys`)
    - _Requisitos: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6_

  - [x] 6.2 Implementar `PhpJsonAttribute` — deserialización de atributos
    - Para cada Atributo_Serializable, insertar en `extract{Tipo}Fields` del Reader:
      - BasicType: `$obj->setNombre($data['nombre'])`
      - EnumType: `$obj->setNombre({EnumClass}::toEnum($data['nombre']))`
      - RecordType: `$obj->setNombre(self::read{RecordType}Record($data['nombre']))`
    - Manejar cardinalidades: Single (con validación estricta si es obligatorio), Optional, Array, Map
    - Añadir cada clave procesada a `$processedKeys`
    - _Requisitos: 3.1, 3.4, 3.5, 3.6, 4.2, 5.1, 5.2, 5.3, 5.4, 6.2, 6.3, 7.4, 7.5_

  - [x] 6.3 Implementar `PhpJsonReference` — deserialización de referencias
    - Para cada Referencia_Serializable, insertar en `extract{Tipo}Fields` del Reader:
      - Containment: `$child = $deserializer->readObject($data['nombre'], $strict); $obj->setNombre($child)`
      - Owner / Normal sin target: `$deserializer->addPendingRef("{$eId}#nombre", $data['nombre'])`
      - Inversa (Normal con target): OMITIR (no generar código de lectura)
    - Manejar cardinalidades: Single, Optional, Array (con `addPendingRef` indexado), Map (con `addPendingRef` con clave)
    - _Requisitos: 3.1, 9.5, 13.3, 13.4_

  - [x] 6.4 Implementar `PhpJsonClassType` — métodos del Reader (resolve*References)
    - Para cada ClassType_Serializable, generar en el Reader:
      - Método estático `resolve{Tipo}References($obj, $eResource, $deserializer)` que resuelve SOLO las referencias no-containment propias del tipo
      - Si hereda, delegar primero a `resolve{Padre}References`
      - Para cada referencia no-containment propia, construir la clave `"eId#campo"`, buscar en el mapa del deserializer, resolver el targetEId en el EResource, y asignar via setter
    - _Requisitos: 9.5, 9.6, 13.3, 13.4_

  - [x] 6.5 Implementar `PhpJsonRecordType` — deserialización de RecordTypes
    - Para cada RecordType, generar en el Reader un método estático `read{NombreRecordType}Record($data)` que crea una instancia via `{RecordType}::create()` y asigna cada campo
    - Manejar RecordTypes anidados
    - _Requisitos: 4.2_

  - [ ]* 6.6 Escribir tests unitarios para el Reader PHP generado
    - Verificar deserialización de un JSON completo a instancias del modelo
    - Verificar resolución de referencias en segunda pasada
    - Verificar modo estricto: error con campos desconocidos, error con campos obligatorios ausentes
    - Verificar modo permisivo: campos desconocidos ignorados
    - Verificar deserialización de RecordTypes y EnumTypes
    - _Requisitos: 3.1, 3.2, 3.3, 3.4, 3.5, 6.2, 6.3, 9.5, 9.6, 13.3, 13.4_

- [ ] 7. Checkpoint — Verificar Reader JSON PHP y round-trip
  - Asegurar que todos los tests pasan. Verificar round-trip completo: serializar una instancia con el Writer, deserializarla con el Reader, y comparar. Preguntar al usuario si surgen dudas.

- [ ] 8. Pipeline 2 — Generación de serialización JSON (C++)
  - [ ] 8.1 Crear `src/Code/Cpp/CppFactory.php` para generar `{Paquete}Factory` en C++
    - Seguir el mismo patrón que `PhpFactory` pero generando código C++ (header `.hpp` + source `.cpp`)
    - Generar la clase `ExampleFactory` con métodos `getPrefix()`, `create()`, y `create{Tipo}()` usando `std::shared_ptr`
    - Integrar en `CppPackage::generateCode()` o en el pipeline del modelo C++
    - _Requisitos: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 10.2_

  - [ ] 8.2 Implementar `CppJsonPackage::generateCode()` para crear ficheros Writer/Reader C++
    - Generar `{NombrePaquete}JSONWriter.hpp/.cpp` y `{NombrePaquete}JSONReader.hpp/.cpp`
    - Incluir los headers necesarios (`nlohmann/json.hpp`, headers del paquete, headers de Core)
    - Crear los places para que las clases derivadas inserten su código
    - _Requisitos: 1.1, 1.3, 1.4, 10.2, 10.4_

  - [ ] 8.3 Implementar `CppJsonClassType::generateCode()` — Writer y Reader C++
    - Generar métodos estáticos `insert{Tipo}Fields`, `writeObject`, `write` en el Writer
    - Generar métodos estáticos `extract{Tipo}Fields`, `readObject`, `resolve{Tipo}References` en el Reader
    - Usar `nlohmann::json` para manipulación JSON
    - Seguir el patrón de delegación jerárquica al padre
    - _Requisitos: 2.1, 2.2, 2.3, 2.4, 2.5, 3.1, 3.2, 3.3, 10.2_

  - [ ] 8.4 Implementar `CppJsonAttribute::generateCode()` y `CppJsonReference::generateCode()`
    - Serialización/deserialización de atributos y referencias en C++
    - Manejar todas las cardinalidades y tipos de referencia
    - Usar convenciones C++ (shared_ptr, const ref, etc.)
    - _Requisitos: 4.1, 4.2, 5.1, 5.2, 5.3, 5.4, 6.1, 6.2, 7.1, 7.2, 9.1, 9.2, 9.3, 9.4, 9.5, 9.6_

  - [ ] 8.5 Implementar `CppJsonRecordType`, `CppJsonEnumType`, `CppJsonBasicType`
    - Generar métodos `write{RecordType}Record` / `read{RecordType}Record` para RecordTypes
    - Generar serialización de enumerados usando `toString`/`toEnum`
    - Generar serialización de tipos básicos según el mapeo definido
    - _Requisitos: 4.1, 4.2, 4.3, 5.1, 5.2, 5.3, 5.4, 6.1, 6.2, 6.3_

  - [ ]* 8.6 Escribir tests de integración para la generación C++
    - Generar código para `examples/basic-2/example.cdml` con `--serialize json` para C++
    - Verificar que los ficheros generados se parsean correctamente (sintaxis válida)
    - Verificar que la estructura del JSON generado es idéntica a la de PHP (interoperabilidad)
    - _Requisitos: 8.3, 10.2_

- [ ] 9. Checkpoint — Verificar generación C++
  - Asegurar que todos los tests pasan y que el código C++ generado es correcto. Preguntar al usuario si surgen dudas.

- [ ] 10. Pipeline 2 — Generación de serialización JSON (Ada)
  - [ ] 10.1 Crear `src/Code/Ada/AdaFactory.php` para generar `{Paquete}Factory` en Ada
    - Generar paquete Ada `Basic.Example.Factory` con spec (`.ads`) y body (`.adb`)
    - Generar funciones `Get_Prefix`, `Create`, y `Create_{Tipo}` usando `EClass_Access`
    - Integrar en `AdaPackage::generateCode()` o en el pipeline del modelo Ada
    - _Requisitos: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 10.3_

  - [ ] 10.2 Implementar `AdaJsonPackage::generateCode()` para crear ficheros Writer/Reader Ada
    - Generar `basic-example-json_writer.ads/.adb` y `basic-example-json_reader.ads/.adb`
    - Incluir las cláusulas `with`/`use` necesarias (`GNATCOLL.JSON`, paquetes del modelo, paquetes Core)
    - Crear los places para que las clases derivadas inserten su código
    - _Requisitos: 1.1, 1.3, 1.4, 10.3, 10.4_

  - [ ] 10.3 Implementar `AdaJsonClassType::generateCode()` — Writer y Reader Ada
    - Generar procedimientos/funciones `Insert_{Tipo}_Fields`, `Write_Object`, `Write` en el Writer
    - Generar procedimientos/funciones `Extract_{Tipo}_Fields`, `Read_Object`, `Resolve_{Tipo}_References` en el Reader
    - Usar `GNATCOLL.JSON` para manipulación JSON
    - Seguir el patrón de delegación jerárquica al padre
    - _Requisitos: 2.1, 2.2, 2.3, 2.4, 2.5, 3.1, 3.2, 3.3, 10.3_

  - [ ] 10.4 Implementar `AdaJsonAttribute::generateCode()` y `AdaJsonReference::generateCode()`
    - Serialización/deserialización de atributos y referencias en Ada
    - Manejar todas las cardinalidades y tipos de referencia
    - Usar convenciones Ada (Access types, tagged types, etc.)
    - _Requisitos: 4.1, 4.2, 5.1, 5.2, 5.3, 5.4, 6.1, 6.2, 7.1, 7.2, 9.1, 9.2, 9.3, 9.4, 9.5, 9.6_

  - [ ] 10.5 Implementar `AdaJsonRecordType`, `AdaJsonEnumType`, `AdaJsonBasicType`
    - Generar funciones `Write_{RecordType}Record` / `Read_{RecordType}Record` para RecordTypes
    - Generar serialización de enumerados usando `To_String`/`To_Enum`
    - Generar serialización de tipos básicos según el mapeo definido
    - _Requisitos: 4.1, 4.2, 4.3, 5.1, 5.2, 5.3, 5.4, 6.1, 6.2, 6.3_

  - [ ]* 10.6 Escribir tests de integración para la generación Ada
    - Generar código para `examples/basic-2/example.cdml` con `--serialize json` para Ada
    - Verificar que los ficheros generados se parsean correctamente (sintaxis válida)
    - Verificar que la estructura del JSON generado es idéntica a la de PHP y C++ (interoperabilidad)
    - _Requisitos: 8.3, 10.3_

- [ ] 11. Checkpoint — Verificar generación Ada
  - Asegurar que todos los tests pasan y que el código Ada generado es correcto. Preguntar al usuario si surgen dudas.

- [ ] 12. Implementar `PhpJsonSpecification`, `CppJsonSpecification`, `AdaJsonSpecification`
  - Implementar `generateCode()` en las clases `{Lang}JsonSpecification` para generar código a nivel de especificación si es necesario (e.g., registro de Writers/Readers en el JSONSerializer/JSONDeserializer, o cualquier código de inicialización global)
  - _Requisitos: 1.1, 10.1, 10.2, 10.3_

- [ ]* 13. Tests basados en propiedades (PBT) — Round-trip PHP
  - [ ]* 13.1 Escribir test PBT para Propiedad 1: Round-trip de serialización/deserialización
    - **Propiedad 1: Round-trip de serialización/deserialización**
    - Generar instancias aleatorias de ClassType_Serializables con valores arbitrarios, serializar con el Writer, deserializar con el Reader, y verificar que la instancia reconstruida es igual a la original
    - **Valida: Requisitos 8.3, 3.1, 3.2, 4.2, 6.2, 7.4, 7.5, 9.5, 9.6, 13.3, 13.4**

  - [ ]* 13.2 Escribir test PBT para Propiedad 2: Completitud de la serialización
    - **Propiedad 2: Completitud de la serialización**
    - Generar instancias aleatorias, serializar, y verificar que el JSON contiene una clave por cada miembro serializable (incluidos heredados) y ninguna clave de miembros transient
    - **Valida: Requisitos 2.1, 2.2, 2.3, 2.4, 2.5**

  - [ ]* 13.3 Escribir test PBT para Propiedad 3: Estructura correcta de referencias
    - **Propiedad 3: Estructura correcta de referencias**
    - Generar grafos de objetos con relaciones containment/owner/normal, serializar, y verificar que containment se serializa inline y no-containment como eId string
    - **Valida: Requisitos 2.6, 9.1, 9.2**

  - [ ]* 13.4 Escribir test PBT para Propiedad 4: Omisión de referencias inversas
    - **Propiedad 4: Omisión de referencias bidireccionales inversas**
    - Generar pares bidireccionales, serializar, y verificar que las referencias inversas están ausentes del JSON
    - **Valida: Requisitos 2.7, 9.3, 9.4**

  - [ ]* 13.5 Escribir test PBT para Propiedad 5: Formato JSON canónico
    - **Propiedad 5: Formato JSON canónico**
    - Generar instancias, serializar, y verificar que las claves aparecen en el orden correcto (eType, eId, heredados, propios) con nombres CDML sin transformaciones
    - **Valida: Requisitos 8.1, 8.2**

  - [ ]* 13.6 Escribir test PBT para Propiedad 6: Modo estricto vs permisivo
    - **Propiedad 6: Modo estricto rechaza campos desconocidos, modo permisivo los ignora**
    - Generar JSON con campos extra, deserializar en ambos modos, y verificar que el modo estricto señala error y el permisivo ignora
    - **Valida: Requisito 3.3**

  - [ ]* 13.7 Escribir test PBT para Propiedad 7: Resolución de eType
    - **Propiedad 7: Resolución correcta de eType por el Registro_Factorías**
    - Generar eTypes aleatorios válidos, verificar que el FactoryRegistry crea instancias del tipo correcto con eId asignado y registrado en EResource
    - **Valida: Requisitos 12.6, 13.2, 14.3**

  - [ ]* 13.8 Escribir test PBT para Propiedad 8: Mapeo de tipos CDML a JSON
    - **Propiedad 8: Mapeo correcto de tipos CDML a tipos JSON**
    - Generar valores aleatorios de cada BasicType y EnumType, serializar, y verificar que el tipo JSON resultante es correcto
    - **Valida: Requisitos 5.1, 5.2, 5.3, 5.4, 6.1**

- [ ] 14. Checkpoint final — Verificar todo
  - Asegurar que todos los tests pasan, que la generación funciona para los tres lenguajes, y que el JSON producido es interoperable. Preguntar al usuario si surgen dudas.

## Notas

- Las tareas marcadas con `*` son opcionales y pueden omitirse para un MVP más rápido
- Cada tarea referencia los requisitos específicos que cubre para trazabilidad
- Los checkpoints aseguran validación incremental
- Los tests basados en propiedades validan las propiedades de corrección universales del diseño
- Los tests unitarios validan casos específicos y condiciones de borde
- Las clases de la librería Core (`FactoryRegistry`, `JSONSerializer`, `JSONDeserializer`) se implementan manualmente por el usuario en `lib/{Lang}/Core/` — NO son parte de este plan
- Las clases skeleton en `src/Code/{Lang}/Json/` ya existen (generadas por `generate-derived-format-classes.php`) y deben completarse con la lógica de generación
