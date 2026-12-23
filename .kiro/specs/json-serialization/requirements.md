# Documento de Requisitos — Serialización JSON

## Introducción

Esta funcionalidad extiende el generador de código `cdt-datamodel-tool` para producir clases independientes de serialización y deserialización JSON para todos los lenguajes soportados (Ada, C++ y PHP). El código de serialización se genera en clases separadas del modelo (Writer y Reader), de forma que el modelo generado actualmente no se modifica. Esta separación permite soportar múltiples mecanismos de serialización (JSON ahora, XML/OSLC en el futuro) sin alterar el código del modelo. Los serializadores utilizan la API pública existente del modelo (getters, setters, constructores) para leer los objetos durante la serialización y para crearlos durante la deserialización, garantizando la interoperabilidad entre lenguajes: un objeto serializado en cualquier lenguaje producirá un JSON idéntico que podrá ser deserializado en cualquier otro lenguaje soportado.

## Glosario

- **Generador**: La herramienta `cdt-datamodel-tool` que lee definiciones IDML y genera código en los lenguajes destino.
- **Modelo_IDML**: Definición de un modelo de objetos escrita en el lenguaje IDML, compuesta por paquetes, tipos y sus miembros.
- **Modelo_Generado**: Código fuente generado por el Generador a partir del Modelo_IDML que define las clases, atributos, referencias y sus métodos de acceso (getters, setters, constructores). Este código no se modifica por la funcionalidad de serialización.
- **API_Pública_Modelo**: Conjunto de métodos públicos del Modelo_Generado (getters, setters, constructores, métodos `create`) que los serializadores utilizan para leer y construir instancias del modelo.
- **Clasificador**: Elemento del modelo que define un tipo: EClassType, ERecordType, EEnumType o EBasicType.
- **ClassType_Serializable**: Un EClassType cuyo método `isSerializable()` devuelve verdadero (hereda de EClass y no es transient).
- **RecordType**: Estructura de datos (ERecordType) compuesta por atributos con tipos básicos, enumerados u otros RecordTypes.
- **EnumType**: Tipo enumerado (EEnumType) con literales que tienen un nombre, una etiqueta (label) y un valor ordinal.
- **BasicType**: Tipo básico (EBasicType) con representaciones nativas por lenguaje (EBoolean, EInt, EString, EFloat, etc.).
- **Atributo_Serializable**: Un EAttribute que no es transient.
- **Referencia_Serializable**: Un EReference que no es transient.
- **Cardinalidad**: Propiedad de un atributo o referencia que indica si es singular (Single), opcional (?), array ([]) o mapa ({}).
- **JSON_Canónico**: Representación JSON determinista donde las claves de objetos JSON se emiten en el orden de declaración del modelo IDML, garantizando que el mismo modelo produzca el mismo JSON independientemente del lenguaje.
- **Serialización**: Proceso de convertir una instancia de un objeto del modelo a su representación JSON, realizado por un Writer.
- **Deserialización**: Proceso de reconstruir una instancia de un objeto del modelo a partir de su representación JSON, realizado por un Reader.
- **Writer**: Clase generada independiente del modelo, responsable de serializar instancias del modelo a JSON. Se nombra con el patrón `{NombrePaquete}JSONWriter` (e.g., `ExampleJSONWriter`). Accede al modelo exclusivamente a través de la API_Pública_Modelo.
- **Reader**: Clase generada independiente del modelo, responsable de deserializar JSON a instancias del modelo. Se nombra con el patrón `{NombrePaquete}JSONReader` (e.g., `ExampleJSONReader`). Construye instancias del modelo exclusivamente a través de la API_Pública_Modelo.
- **Mecanismo_Serialización**: Conjunto de Writer y Reader para un formato específico (e.g., JSON). La arquitectura permite añadir nuevos mecanismos (e.g., XML) sin modificar el Modelo_Generado.
- **eType**: Cadena identificadora del tipo completo de un ClassType (e.g., "Basic.Example/Bar"), utilizada para discriminar el tipo concreto durante la deserialización polimórfica.
- **eId**: Identificador único de cada instancia de un ClassType_Serializable, almacenado en la clase base EClass. Se utiliza para serializar referencias no-containment (como cadena JSON) y para registrar los objetos deserializados en el EResource, permitiendo la resolución de referencias en una segunda pasada.
- **EResource**: Contenedor suministrado por el usuario del API que almacena los objetos deserializados indexados por su eId. Permite resolver referencias entre objetos durante la segunda pasada de la deserialización.
- **Factoría_Paquete**: Clase factoría generada por cada paquete IDML que puede crear instancias de todos los ClassType_Serializables definidos en ese paquete. Se nombra con el patrón `{NombrePaquete}Factory` (e.g., para el paquete `Example`, la clase se llamará `ExampleFactory`). La jerarquía de factorías refleja la jerarquía de paquetes del Modelo_IDML. Al crear una instancia, la Factoría_Paquete la registra automáticamente en el EResource con su eId.
- **Registro_Factorías**: Gestor central donde las Factorías_Paquete se registran a sí mismas. Durante la deserialización, el Reader consulta el Registro_Factorías para resolver una cadena eType al ClassType concreto correspondiente, delegando la creación de la instancia a la Factoría_Paquete adecuada. El Registro_Factorías es independiente del formato de serialización, permitiendo su reutilización por múltiples Mecanismos_Serialización.
- **Segunda_Pasada**: Fase de la deserialización en la que, una vez creados todos los objetos y registrados en el EResource, el Reader resuelve las referencias no-containment sustituyendo las cadenas eId por los objetos reales consultando el EResource.
- **Referencia_Bidireccional**: Par de EReferences opuestas entre dos ClassTypes donde una es la propietaria (owner de la relación) y la otra es la inversa. Durante la serialización, solo el owner serializa el eId del objeto referenciado. Durante la deserialización, el owner es el responsable de reconstruir la relación bidireccional.

## Requisitos

### Requisito 1: Separación del código de serialización respecto al modelo

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que el código de serialización se genere en clases independientes del modelo, para poder soportar múltiples mecanismos de serialización sin modificar el código del modelo.

#### Criterios de aceptación

1. **CUANDO** el Generador produce código de serialización JSON, el Generador **DEBERÁ** generar las clases Writer y Reader en ficheros separados de las clases del Modelo_Generado.
2. El Generador **DEBERÁ** mantener el Modelo_Generado sin modificaciones al añadir la funcionalidad de serialización JSON.
3. **CUANDO** el Generador genera un Writer para un paquete IDML, el Generador **DEBERÁ** nombrar la clase con el patrón `{NombrePaquete}JSONWriter` (e.g., para el paquete `Example`, la clase se llamará `ExampleJSONWriter`).
4. **CUANDO** el Generador genera un Reader para un paquete IDML, el Generador **DEBERÁ** nombrar la clase con el patrón `{NombrePaquete}JSONReader` (e.g., para el paquete `Example`, la clase se llamará `ExampleJSONReader`).
5. El Writer **DEBERÁ** acceder a los datos del modelo exclusivamente a través de la API_Pública_Modelo (getters) para leer los valores a serializar.
6. El Reader **DEBERÁ** construir instancias del modelo exclusivamente a través de la API_Pública_Modelo (constructores `create`, setters) para reconstruir los objetos desde JSON.

### Requisito 2: Serialización a JSON de ClassTypes serializables

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que el Writer generado pueda serializar ClassTypes serializables a JSON, para poder convertir instancias del modelo a formato JSON.

#### Criterios de aceptación

1. **CUANDO** el Writer serializa una instancia de un ClassType_Serializable, el Writer **DEBERÁ** producir una cadena JSON válida con todos los Atributos_Serializables y Referencias_Serializables del tipo, leyendo sus valores mediante los getters de la API_Pública_Modelo.
2. **CUANDO** el Writer serializa una instancia de un ClassType_Serializable que hereda de otro ClassType_Serializable, el Writer **DEBERÁ** incluir los miembros serializables heredados del tipo padre.
3. **CUANDO** el Writer serializa una instancia de un ClassType_Serializable, el Writer **DEBERÁ** excluir todo atributo o referencia marcado como transient.
4. **CUANDO** el Writer serializa una instancia de un ClassType_Serializable, el Writer **DEBERÁ** incluir en el JSON generado un campo `"eType"` con el valor del eType del ClassType concreto.
5. **CUANDO** el Writer serializa una instancia de un ClassType_Serializable, el Writer **DEBERÁ** incluir en el JSON generado un campo `"eId"` con el valor del eId de la instancia, obtenido de la clase base EClass.
6. **CUANDO** el Writer serializa una Referencia_Serializable de tipo containment cuyo tipo destino es un ClassType_Serializable, el Writer **DEBERÁ** serializar el objeto referenciado de forma completa (inline) como un objeto JSON anidado dentro del JSON del objeto contenedor.
7. **CUANDO** el Writer serializa un objeto ClassType_Serializable anidado por containment que tiene una referencia inversa (bidireccional) hacia el objeto contenedor, el Writer **DEBERÁ** omitir dicha referencia inversa para evitar ciclos en la serialización.

### Requisito 3: Deserialización desde JSON de ClassTypes serializables

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que el Reader generado pueda reconstruir ClassTypes serializables desde JSON, para poder recrear instancias del modelo a partir de JSON.

#### Criterios de aceptación

1. **CUANDO** el Reader procesa una cadena JSON válida correspondiente a un ClassType_Serializable, el Reader **DEBERÁ** solicitar al Registro_Factorías la creación de la instancia del tipo concreto y asignar cada campo JSON al Atributo_Serializable o Referencia_Serializable correspondiente mediante los setters de la API_Pública_Modelo.
2. **CUANDO** el Reader encuentra un campo `"eType"` en el JSON, el Reader **DEBERÁ** consultar el Registro_Factorías con el valor de eType para que la Factoría_Paquete correspondiente instancie el ClassType concreto (deserialización polimórfica).
3. **CUANDO** el Reader encuentra un campo JSON que no corresponde a ningún miembro serializable del tipo y el modo de deserialización es permisivo, el Reader **DEBERÁ** ignorar el campo desconocido sin producir un error. **CUANDO** el modo de deserialización es estricto, el Reader **DEBERÁ** señalar un error indicando el campo no esperado, para prevenir incompatibilidades entre versiones del modelo de datos.
4. **CUANDO** el Reader recibe un JSON donde falta un campo correspondiente a un Atributo_Serializable o Referencia_Serializable con cardinalidad opcional (?), el Reader **DEBERÁ** mantener el valor por defecto establecido por el constructor `create` del modelo.
5. **CUANDO** el modo de deserialización es estricto y falta en el JSON un campo correspondiente a un Atributo_Serializable o Referencia_Serializable con cardinalidad Single obligatoria (no opcional), el Reader **DEBERÁ** señalar un error indicando el campo requerido ausente.
6. **CUANDO** el modo de deserialización es estricto y un campo con cardinalidad Array tiene restricciones min/max definidas en el modelo IDML, el Reader **DEBERÁ** verificar que el número de elementos del array JSON cumple dichas restricciones, señalando un error si no se cumplen.

### Requisito 4: Serialización de RecordTypes

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que las estructuras (RecordType) sean serializables a JSON mediante el Writer, para poder incluirlas como parte de objetos serializados.

#### Criterios de aceptación

1. **CUANDO** el Writer serializa un atributo cuyo tipo es un RecordType, el Writer **DEBERÁ** producir un objeto JSON con todos los Atributos_Serializables del RecordType, leyendo sus valores mediante los getters de la API_Pública_Modelo.
2. **CUANDO** el Reader procesa un objeto JSON correspondiente a un RecordType, el Reader **DEBERÁ** reconstruir una instancia del RecordType utilizando la API_Pública_Modelo.
3. **CUANDO** un RecordType contiene un atributo cuyo tipo es otro RecordType, el Writer **DEBERÁ** serializar el atributo anidado como un objeto JSON anidado.

### Requisito 5: Serialización de tipos básicos (BasicType)

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que los tipos básicos se serialicen de forma consistente a JSON, para garantizar la interoperabilidad entre lenguajes.

#### Criterios de aceptación

1. El Writer **DEBERÁ** serializar valores de tipo EBoolean como valores JSON booleanos (`true`/`false`).
2. El Writer **DEBERÁ** serializar valores de tipos enteros (EInt, EUInt, EShort, ELong, EByte y sus variantes unsigned) como valores JSON numéricos enteros.
3. El Writer **DEBERÁ** serializar valores de tipos decimales (EFloat, EDouble) como valores JSON numéricos de punto flotante.
4. El Writer **DEBERÁ** serializar valores de tipo EString como valores JSON de tipo cadena (string).

### Requisito 6: Serialización de tipos enumerados (EnumType)

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que los enumerados se serialicen usando su etiqueta (label), para que el JSON sea legible y consistente entre lenguajes.

#### Criterios de aceptación

1. El Writer **DEBERÁ** serializar valores de EnumType como cadenas JSON utilizando la etiqueta (label) del literal del enumerado.
2. **CUANDO** el Reader encuentra una cadena JSON correspondiente a un EnumType, el Reader **DEBERÁ** convertir la cadena a su valor enumerado utilizando la función de conversión `toEnum` existente de la API_Pública_Modelo.
3. **SI** el Reader recibe una cadena JSON que no corresponde a ningún literal del EnumType, **ENTONCES** el Reader **DEBERÁ** señalar un error de deserialización.

### Requisito 7: Serialización de cardinalidades (colecciones)

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que los atributos y referencias con cardinalidad múltiple se serialicen correctamente, para representar arrays y mapas en JSON.

#### Criterios de aceptación

1. **CUANDO** un Atributo_Serializable o Referencia_Serializable tiene cardinalidad Array, el Writer **DEBERÁ** serializar la colección como un array JSON.
2. **CUANDO** un Atributo_Serializable o Referencia_Serializable tiene cardinalidad Map, el Writer **DEBERÁ** serializar la colección como un objeto JSON donde las claves son las claves del mapa.
3. **CUANDO** una Referencia_Serializable tiene cardinalidad Single opcional (?) y su valor no está presente (null), el Writer **DEBERÁ** serializar el valor como `null` en JSON. Nota: los atributos con cardinalidad opcional siempre tienen un valor asignado (por defecto) en el modelo actual, por lo que se serializan con su valor; no existe actualmente un mecanismo para distinguir si un atributo opcional ha sido establecido explícitamente.
4. **CUANDO** el Reader encuentra un array JSON, el Reader **DEBERÁ** reconstruir la colección con cardinalidad Array correspondiente utilizando los métodos `add` de la API_Pública_Modelo.
5. **CUANDO** el Reader encuentra un objeto JSON correspondiente a un mapa, el Reader **DEBERÁ** reconstruir la colección con cardinalidad Map correspondiente utilizando los métodos de la API_Pública_Modelo.
6. **CUANDO** un Atributo_Serializable o Referencia_Serializable con cardinalidad Array tiene restricciones min/max definidas en el modelo IDML, el Writer **DEBERÁ** verificar en modo estricto que el número de elementos cumple dichas restricciones antes de serializar, señalando un error si no se cumplen.

### Requisito 8: Interoperabilidad entre lenguajes

**Historia de usuario:** Como desarrollador que trabaja con múltiples lenguajes, quiero que la serialización JSON sea idéntica independientemente del lenguaje, para poder serializar en un lenguaje y deserializar en otro.

#### Criterios de aceptación

1. El Writer **DEBERÁ** emitir las claves JSON en el orden de declaración de los miembros en el Modelo_IDML (JSON_Canónico).
2. El Writer **DEBERÁ** utilizar como clave JSON el nombre del miembro tal como está definido en el Modelo_IDML, sin transformaciones de convención de nombres del lenguaje destino.
3. **PARA TODOS** los ClassType_Serializables, **CUANDO** una instancia se serializa a JSON mediante el Writer en cualquier lenguaje soportado y se deserializa mediante el Reader en cualquier otro lenguaje soportado, la instancia reconstruida **DEBERÁ** contener los mismos valores en todos sus Atributos_Serializables y Referencias_Serializables que la instancia original (propiedad round-trip).

### Requisito 9: Serialización de referencias (EReference)

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que las referencias entre objetos se serialicen correctamente según su tipo de relación, para preservar la estructura del grafo de objetos.

#### Criterios de aceptación

1. **CUANDO** una Referencia_Serializable tiene relación de contención (containment), el Writer **DEBERÁ** serializar el objeto referenciado de forma completa (inline) dentro del JSON del objeto contenedor.
2. **CUANDO** una Referencia_Serializable no es de contención (containment), el Writer **DEBERÁ** serializar la referencia utilizando el eId del objeto referenciado como cadena JSON.
3. **CUANDO** un objeto se serializa inline (debido a una relación containment), el Writer **DEBERÁ** omitir la referencia del objeto anidado hacia el objeto contenedor para evitar ciclos en la serialización.
4. **CUANDO** una Referencia_Bidireccional no es de contención, solo el owner de la relación **DEBERÁ** serializar el eId del objeto referenciado; la referencia inversa **DEBERÁ** ser omitida por el Writer.
5. **CUANDO** el Reader deserializa una referencia no-containment, el Reader **DEBERÁ** resolver la referencia al objeto real en la Segunda_Pasada consultando el EResource. La estrategia concreta de resolución (almacenamiento temporal de eIds o relectura del JSON) se definirá en el diseño técnico.
6. **CUANDO** el Reader resuelve una Referencia_Bidireccional en la Segunda_Pasada, el Reader **DEBERÁ** establecer la referencia únicamente desde el owner; la API_Pública_Modelo se encargará automáticamente de reconstruir el extremo inverso de la relación bidireccional.

### Requisito 10: Generación de código para todos los lenguajes soportados

**Historia de usuario:** Como desarrollador, quiero que las clases Writer y Reader se generen para Ada, C++ y PHP, para poder usar la serialización JSON en cualquiera de los lenguajes destino.

#### Criterios de aceptación

1. El Generador **DEBERÁ** generar las clases Writer y Reader de serialización JSON para el lenguaje PHP siguiendo las convenciones del código PHP generado existente.
2. El Generador **DEBERÁ** generar las clases Writer y Reader de serialización JSON para el lenguaje C++ siguiendo las convenciones del código C++ generado existente.
3. El Generador **DEBERÁ** generar las clases Writer y Reader de serialización JSON para el lenguaje Ada siguiendo las convenciones del código Ada generado existente.
4. El Generador **DEBERÁ** utilizar las bibliotecas JSON nativas o estándar de cada lenguaje destino para la manipulación de JSON.

### Requisito 11: Exclusión de tipos y paquetes transient

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que los tipos y paquetes marcados como transient no generen código de serialización, para evitar generar código innecesario.

#### Criterios de aceptación

1. **CUANDO** el Generador procesa un EClassType marcado como transient, el Generador **DEBERÁ** omitir la generación de lógica de serialización para ese tipo en el Writer y el Reader.
2. **CUANDO** el Generador procesa un EPackage marcado como transient, el Generador **DEBERÁ** omitir la generación de las clases Writer y Reader para ese paquete.
3. **CUANDO** el Generador procesa un EClassType que hereda de un tipo transient, el Generador **DEBERÁ** omitir la generación de lógica de serialización para ese tipo en el Writer y el Reader.

### Requisito 12: Factorías jerárquicas por paquete

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que se genere una clase factoría por cada paquete IDML, para poder crear instancias de los tipos de ese paquete de forma desacoplada del formato de serialización.

#### Criterios de aceptación

1. **CUANDO** el Generador procesa un paquete IDML que contiene al menos un ClassType_Serializable, el Generador **DEBERÁ** generar una clase Factoría_Paquete nombrada con el patrón `{NombrePaquete}Factory` (e.g., `ExampleFactory`).
2. La Factoría_Paquete **DEBERÁ** exponer un método de creación por cada ClassType_Serializable definido en su paquete, utilizando el constructor `create` de la API_Pública_Modelo para instanciar el tipo correspondiente.
3. **CUANDO** un paquete IDML contiene subpaquetes, la jerarquía de Factorías_Paquete generadas **DEBERÁ** reflejar la jerarquía de paquetes del Modelo_IDML.
4. La Factoría_Paquete **DEBERÁ** ser independiente del formato de serialización, de modo que pueda ser reutilizada por múltiples Mecanismos_Serialización (JSON, XML, OSLC u otros).
5. **CUANDO** el Generador procesa un paquete IDML marcado como transient, el Generador **DEBERÁ** omitir la generación de la Factoría_Paquete para ese paquete.
6. La Factoría_Paquete **DEBERÁ** ser capaz de resolver una cadena eType correspondiente a un ClassType_Serializable de su paquete y devolver una nueva instancia del tipo concreto.

### Requisito 13: Registro de objetos en EResource y resolución de referencias

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero que los objetos deserializados se registren en un EResource con su eId, para poder resolver las referencias entre objetos en una segunda pasada de la deserialización.

#### Criterios de aceptación

1. El Reader **DEBERÁ** recibir una instancia de EResource suministrada por el usuario del API como parámetro de la deserialización.
2. **CUANDO** la Factoría_Paquete crea un objeto durante la deserialización, la Factoría_Paquete **DEBERÁ** registrar el objeto en el EResource indexado por su eId.
3. **CUANDO** el Reader ha completado la primera pasada de deserialización (creación de todos los objetos y asignación de atributos y referencias de contención), el Reader **DEBERÁ** ejecutar una Segunda_Pasada para resolver todas las referencias no-containment.
4. **CUANDO** el Reader ejecuta la Segunda_Pasada, el Reader **DEBERÁ** resolver cada referencia no-containment sustituyendo el eId por el objeto real obtenido del EResource. La estrategia concreta para obtener los eIds pendientes (almacenamiento temporal o relectura del JSON) se definirá en el diseño técnico.
5. **SI** el Reader encuentra un eId en la Segunda_Pasada que no corresponde a ningún objeto registrado en el EResource, **ENTONCES** el Reader **DEBERÁ** señalar un error de resolución de referencia. Nota: en el futuro se contempla soportar referencias *lazy* (resolución diferida al primer acceso, permitiendo que el objeto referenciado provenga de una deserialización posterior) y referencias *volatile* (consulta al EResource en cada acceso, para reflejar cambios en el objeto referenciado). Estas opciones tienen baja prioridad y no se implementarán en esta iteración.

### Requisito 14: Registro central de factorías

**Historia de usuario:** Como desarrollador que usa modelos IDML, quiero un registro central donde las factorías de paquete se registren, para que durante la deserialización el Reader pueda resolver cualquier eType al tipo concreto correcto sin conocer directamente todas las factorías.

#### Criterios de aceptación

1. El Generador **DEBERÁ** generar una clase Registro_Factorías que permita registrar y consultar instancias de Factoría_Paquete.
2. **CUANDO** una Factoría_Paquete se registra en el Registro_Factorías, la Factoría_Paquete **DEBERÁ** registrar únicamente el prefijo de paquete del eType (la parte anterior al carácter `/`, e.g., `"Basic.Example"`) y no cada eType individual de los tipos que puede crear.
3. **CUANDO** el Registro_Factorías recibe una solicitud de creación con un eType, el Registro_Factorías **DEBERÁ** extraer el prefijo de paquete del eType y delegar la creación de la instancia a la Factoría_Paquete registrada para ese prefijo.
4. **SI** el Registro_Factorías recibe un eType cuyo prefijo de paquete no corresponde a ninguna Factoría_Paquete registrada, **ENTONCES** el Registro_Factorías **DEBERÁ** señalar un error indicando que el paquete no está registrado.
5. El Registro_Factorías **DEBERÁ** ser independiente del formato de serialización, de modo que el mismo registro pueda ser utilizado por el Reader JSON y por futuros Readers de otros formatos (XML, OSLC).
6. **CUANDO** el Reader necesita instanciar un ClassType_Serializable durante la deserialización, el Reader **DEBERÁ** utilizar el Registro_Factorías en lugar de invocar directamente los constructores del modelo.
