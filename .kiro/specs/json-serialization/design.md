# Documento de Diseño — Serialización JSON

## Visión General

Este diseño describe la extensión del generador de código `cdt-datamodel-tool` para producir clases de serialización/deserialización JSON independientes del modelo, para los tres lenguajes destino: PHP, C++ y Ada.

La funcionalidad se implementa como un nuevo conjunto de clases generadas por paquete CDML:
- **`{Paquete}JSONWriter`** — serializa instancias del modelo a JSON canónico
- **`{Paquete}JSONReader`** — deserializa JSON a instancias del modelo (dos pasadas)
- **`{Paquete}Factory`** — factoría jerárquica por paquete, independiente del formato
- **`Registro_Factorías`** — registro central que mapea prefijos de paquete a factorías

El código de serialización es completamente independiente del modelo generado: accede exclusivamente a la API pública (getters, setters, `create`, `toEnum`/`toString`). El modelo existente no se modifica.

### Decisiones de diseño clave

1. **Estrategia de segunda pasada**: Se opta por **almacenamiento temporal de eIds** en lugar de relectura del JSON. Durante la primera pasada, el Reader almacena en una estructura auxiliar las parejas `(objeto, nombreReferencia, eId)` pendientes. En la segunda pasada, itera sobre esta lista y resuelve cada eId consultando el EResource. Esta estrategia es más eficiente (una sola lectura del JSON) y más simple de implementar en los tres lenguajes.

2. **Generación como extensiones del modelo**: Las clases Writer, Reader y Factory se generan siguiendo el mismo patrón de extensión del modelo que ya usa la herramienta: nuevas clases PHP en `src/Code/{Lang}/` que extienden los tipos del modelo y generan código mediante `generateCode()` + phpfastcode.

3. **Bibliotecas JSON nativas**:
   - **PHP**: `json_encode()` / `json_decode()` (funciones nativas)
   - **C++**: `nlohmann/json` (biblioteca estándar de facto)
   - **Ada**: `GNATCOLL.JSON` (biblioteca estándar de GNAT)

4. **JSON canónico**: Las claves se emiten en el orden de declaración del modelo CDML, usando los nombres CDML sin transformaciones de convención del lenguaje.

## Arquitectura

### Diagrama de componentes

```mermaid
graph TB
    subgraph "Generador (PHP - herramienta)"
        CDML["Modelo CDML<br/>(definición)"]
        GEN["Generador de código"]
        
        subgraph "Nuevos generadores"
            WG["Writer Generator"]
            RG["Reader Generator"]
            FG["Factory Generator"]
            REG["Registry Generator"]
        end
    end
    
    subgraph "Código generado (por lenguaje)"
        subgraph "Modelo (existente, NO se modifica)"
            MC["Clases del modelo<br/>Bar, Baz, Qux..."]
            EC["EClass base<br/>(eId, eType, eContainer)"]
            ER["EResource<br/>(contents indexados por eId)"]
        end
        
        subgraph "Serialización (NUEVO)"
            W["ExampleJSONWriter"]
            R["ExampleJSONReader"]
            F["ExampleFactory"]
            RF["FactoryRegistry"]
        end
    end
    
    CDML --> GEN
    GEN --> WG
    GEN --> RG
    GEN --> FG
    GEN --> REG
    
    WG --> W
    RG --> R
    FG --> F
    REG --> RF
    
    W -.->|"lee via getters"| MC
    R -.->|"crea via create/setters"| MC
    R -.->|"registra objetos"| ER
    R -.->|"consulta factorías"| RF
    F -.->|"crea instancias"| MC
    F -.->|"registra en"| ER
    RF -.->|"delega a"| F
```

### Flujo de serialización

```mermaid
sequenceDiagram
    participant U as Usuario
    participant W as ExampleJSONWriter
    participant M as Instancia del Modelo
    
    U->>W: writeToJSON(objeto)
    W->>M: getEType()
    W->>M: getEId()
    W->>W: Emitir {"eType": "...", "eId": "..."}
    
    loop Para cada atributo serializable
        W->>M: getAtributo()
        W->>W: Serializar valor según tipo
    end
    
    loop Para cada referencia serializable
        alt Containment
            W->>M: getRefContainment()
            W->>W: writeToJSON(objetoContenido) [recursivo]
        else No-containment (owner)
            W->>M: getRefNoContainment()
            W->>M: getEId() del referenciado
            W->>W: Emitir eId como string
        else Bidireccional inversa
            W->>W: Omitir (no serializar)
        end
    end
    
    W-->>U: String JSON
```

### Flujo de deserialización (dos pasadas)

```mermaid
sequenceDiagram
    participant U as Usuario
    participant R as ExampleJSONReader
    participant RF as FactoryRegistry
    participant F as ExampleFactory
    participant ER as EResource
    
    U->>R: readFromJSON(jsonString, eResource)
    
    Note over R: === PRIMERA PASADA ===
    R->>R: Parsear JSON
    R->>R: Leer campo "eType"
    R->>RF: create(eType, eId, eResource)
    RF->>RF: Extraer prefijo paquete
    RF->>F: create(nombreTipo, eId, eResource)
    F->>F: Instanciar via API create()
    F->>F: Asignar eId
    F->>ER: Registrar objeto por eId
    F-->>RF: objeto creado
    RF-->>R: objeto creado
    
    loop Para cada campo JSON
        alt Atributo básico/enum/record
            R->>R: Asignar via setter
        else Referencia containment
            R->>R: readFromJSON(jsonAnidado) [recursivo]
            R->>R: Asignar via setter/add
        else Referencia no-containment
            R->>R: Almacenar (objeto, ref, eId) en pendientes
        end
    end
    
    Note over R: === SEGUNDA PASADA ===
    loop Para cada referencia pendiente
        R->>ER: buscar objeto por eId
        R->>R: Asignar referencia via setter/add
    end
    
    R-->>U: objeto raíz
```


## Componentes e Interfaces

### 1. Componentes del generador (PHP — herramienta)

El generador sigue el patrón existente de extensión del modelo mediante `CodeFactory` + `updateFactory`. Cada elemento del modelo (paquete, clase, atributo, referencia, etc.) tiene su propia clase derivada que implementa `generateCode()` para insertar su código en los ficheros correspondientes.

**Principio clave:** La generación del modelo y la generación de la serialización son procesos disjuntos. No se generan juntos. La única excepción es la **Factoría** (`{Lang}Factory`), que es común a todos los mecanismos de serialización y se genera con el modelo base.

#### 1.1 Librería de soporte (Core) — NO generada

Las siguientes clases forman parte de la **librería de soporte** de cada lenguaje, dentro del paquete Core predefinido (junto con `EClass`, `EResource`, etc.). No son código generado — se mantienen como librerías dentro de la herramienta y se copian al usuario si las necesita:

- **`FactoryRegistry`** — registro central de factorías por prefijo de paquete. Almacena el `EResource`.
- **`JSONSerializer`** — registro central de Writers por prefijo de paquete. Despacha `writeObject` al Writer correcto.
- **`JSONDeserializer`** — registro central de Readers por prefijo de paquete. Despacha `readObject` al Reader correcto. Almacena el mapa de referencias pendientes (`map<string, string>` con clave `"eId#campo"`). Métodos como `addPendingRef`, `findInPendingRefs`, etc. (los nombres definitivos se ajustarán durante la implementación, ya que parte de este código se generará con el propio generador).

Estas clases se mantienen en una estructura dentro de la herramienta:
```
lib/
├── Php/Core/       # FactoryRegistry.php, JSONSerializer.php, JSONDeserializer.php
├── Cpp/Core/       # FactoryRegistry.hpp/.cpp, JSONSerializer.hpp/.cpp, ...
└── Ada/Core/       # factory_registry.ads/.adb, json_serializer.ads/.adb, ...
```

#### 1.2 Estructura de ficheros del generador

```
src/Code/
├── {Lang}/                          # Generador del modelo base (existente, NO se modifica salvo Factory)
│   ├── {Lang}CodeFactory.php        # CodeFactory del modelo (existente)
│   ├── {Lang}ClassType.php          # Genera clases del modelo (existente)
│   ├── {Lang}Attribute.php          # Genera atributos del modelo (existente)
│   ├── {Lang}Reference.php          # Genera referencias del modelo (existente)
│   ├── ...                          # Resto de clases del modelo (existentes)
│   └── {Lang}Factory.php            # NUEVO: genera {Paquete}Factory (común a todos los formatos)
│
└── {Lang}/Json/                     # Generador de serialización JSON (NUEVO)
    ├── {Lang}JsonCodeFactory.php    # CodeFactory de serialización JSON
    ├── {Lang}JsonPackage.php        # Genera ficheros Writer/Reader por paquete
    ├── {Lang}JsonClassType.php      # Genera insert/extract/resolve para ClassTypes
    ├── {Lang}JsonRecordType.php       # Genera write/read para RecordTypes
    ├── {Lang}JsonEnumType.php       # Genera serialización de enumerados
    ├── {Lang}JsonBasicType.php      # Genera serialización de tipos básicos
    ├── {Lang}JsonAttribute.php      # Genera código de serialización por atributo
    ├── {Lang}JsonReference.php      # Genera código de serialización por referencia
    └── {Lang}JsonSpecification.php  # Genera código a nivel de especificación
```

#### 1.3 Patrón de generación: dos pipelines independientes

**Pipeline 1 — Modelo base (existente + Factory):**
1. Se carga el modelo CDML
2. Se aplica `{Lang}CodeFactory::updateFactory()` → las clases del modelo se instancian como `{Lang}ClassType`, `{Lang}Attribute`, etc.
3. Se llama a `generateCode()` en cada elemento → se genera el código del modelo
4. **NUEVO:** `{Lang}Package::generateCode()` también genera `{Paquete}Factory` (si el paquete no es transient y tiene tipos serializables)

**Pipeline 2 — Serialización JSON (nuevo, independiente):**
1. Se carga el modelo CDML (misma lectura)
2. Se aplica `{Lang}JsonCodeFactory::updateFactory()` → las clases del modelo se instancian como `{Lang}JsonClassType`, `{Lang}JsonAttribute`, etc.
3. Se llama a `generateCode()` en cada elemento → cada uno inserta su código de serialización en los ficheros Writer/Reader del paquete
4. El `{Lang}JsonPackage` crea los ficheros `{Paquete}JSONWriter` y `{Paquete}JSONReader`
5. Cada `{Lang}JsonClassType` inserta sus métodos `insert*Fields`, `extract*Fields`, `resolve*References` en el Writer/Reader
6. Cada `{Lang}JsonAttribute` inserta la serialización/deserialización de su atributo
7. Cada `{Lang}JsonReference` inserta la serialización/deserialización de su referencia

**Extensibilidad a otros formatos:** Para añadir XML/OSLC, se crearía `src/Code/{Lang}/Xml/` con su propio `{Lang}XmlCodeFactory` y clases derivadas, siguiendo exactamente el mismo patrón. Las factorías (`{Paquete}Factory`) y la librería Core (`FactoryRegistry`, `JSONSerializer`, `JSONDeserializer`) se reutilizan sin cambios.

#### 1.4 Integración con el sistema de comandos

Los comandos existentes por lenguaje (`PhpCommand`, `CppCommand`, `AdaCommand`) se extienden con una opción `--serialize <format>` que cambia el pipeline de generación:

- **Sin `--serialize`** (por defecto): Pipeline 1 — genera el modelo + `{Paquete}Factory`
- **Con `--serialize json`**: Pipeline 2 — desactiva la generación del modelo y activa la generación de serialización JSON (Writer/Reader)
- **Con `--serialize xml`** (futuro): Pipeline 2 con formato XML/OSLC

Los serializadores disponibles para cada lenguaje se registran en `config/app.php` dentro de la sección `classes`, siguiendo la convención existente:

```php
'classes' => [
    // ... clases existentes ...

    // Code generators (existentes)
    "lang.php" => \Ssaezba\DataModel\Output\PhpGenerator::class,
    "factory.php" => \Ssaezba\DataModel\Code\Php\PhpCodeFactory::class,

    // Serialization factories (NUEVO)
    "serializer.php.json" => \Ssaezba\DataModel\Code\Php\Json\PhpJsonCodeFactory::class,
    // "serializer.php.xml" => \Ssaezba\DataModel\Code\Php\Xml\PhpXmlCodeFactory::class,  // futuro

    "serializer.c++.json" => \Ssaezba\DataModel\Code\Cpp\Json\CppJsonCodeFactory::class,
    "serializer.ada.json" => \Ssaezba\DataModel\Code\Ada\Json\AdaJsonCodeFactory::class,
],
```

**Lógica del comando con `--serialize`:**
1. Leer el modelo CDML (igual que siempre)
2. Buscar `"serializer.{lang}.{format}"` en `config/app.php#classes`
3. Si no existe, error: formato de serialización no soportado para ese lenguaje
4. Aplicar `{Lang}{Format}CodeFactory::updateFactory()` en lugar de `{Lang}CodeFactory::updateFactory()`
5. Ejecutar `generateCode()` → genera Writer/Reader en lugar del modelo
6. Copiar la librería Core al directorio de salida si no existe ya

- Respetan el flag `transient` del paquete: si el paquete es transient, no se genera código de serialización

### 2. Componentes generados (código destino)

Los siguientes componentes son **código generado** por el generador a partir del modelo CDML. `FactoryRegistry`, `JSONSerializer` y `JSONDeserializer` no son código generado — forman parte de la librería Core (ver secciones 1.1 y 3).

#### 2.1 PackageFactory (Factoría_Paquete) — generada con el modelo

Una clase por paquete CDML no-transient que contenga al menos un ClassType serializable. Se genera en el Pipeline 1 (modelo base).

**Interfaz pública:**

```
ExampleFactory
├── getPrefix(): string                    # Devuelve "Basic.Example"
├── create(typeName: string, eId: string): # Crea instancia del tipo indicado
│          EClass                          #   (el FactoryRegistry se encarga de registrar en EResource)
└── createBar(eId): Bar                    # Método específico por tipo
    createQux(eId): Qux
    createBaz(eId): Baz
```

**Lógica de creación:**
1. Invoca el constructor `create()` de la API del modelo (e.g., `Bar::create()`)
2. Asigna el `eId` al objeto creado via `setEId(eId)`
3. Registra el objeto en el `EResource` via `eResource.addToContents(objeto)` (o el método `add` correspondiente)
4. Devuelve el objeto

#### 2.2 JSONWriter (por paquete) — generado en Pipeline 2

Una clase por paquete CDML no-transient. Responsable de serializar instancias del modelo a JSON. Hereda de `JsonWriter` (clase base de la librería Core), lo que permite su registro en el `JSONSerializer` y la invocación polimórfica de `writeObject`. Los métodos `write` y `writeObject` son **métodos de instancia** (heredados/sobreescritos de `JsonWriter`). Los métodos `insert*Fields` siguen siendo **estáticos** para permitir la delegación jerárquica cross-package al padre.

**Clase base (librería Core):**
```
JsonWriter (abstracta, hereda de EWriter)
├── getPrefix(): string                    # Prefijo del paquete
├── write(obj: EClass): string             # Serializa a JSON string (llama a writeObject)
└── writeObject(obj: EClass): array/json   # Serializa ClassType a array/json (abstracto)
```

**Interfaz pública:**

```
ExampleJSONWriter extends JsonWriter
├── getPrefix(): string                                    # Devuelve "Basic.Example"
├── writeObject(obj: EClass): array                        # Despacha a insert{Tipo}Fields
├── static insertBarFields(obj, jsonObject,                # Inserta campos propios de Bar en json
│       serializer: JSONSerializer): void
├── static insertBazFields(obj, jsonObject,                # Inserta campos propios de Baz en json
│       serializer: JSONSerializer): void
├── static insertQuxFields(obj, jsonObject,                # Inserta campos propios de Qux,
│       serializer: JSONSerializer): void                  #   delega a insertBazFields (padre)
└── static writeEstructuraRecord(obj: Estructura): array      # Serializa un RecordType a array JSON
```

**Convención de nombres de métodos:**
- `writeObject` — método de instancia (sobreescrito de `JsonWriter`). Crea el array JSON con `eType`/`eId` y despacha a `insert{Tipo}Fields`. El `JSONSerializer` invoca este método polimórficamente.
- `write` — método de instancia (heredado de `JsonWriter`). Llama a `writeObject` y convierte a JSON string.
- `insert{Tipo}Fields` — **estático**. Inserta los campos propios de un ClassType en un array JSON existente. Recibe el `JSONSerializer` para serializar objetos containment de cualquier paquete. La delegación jerárquica al padre funciona cross-package porque son estáticos.
- `write{Tipo}Record` — **estático**. Crea y devuelve un array JSON nuevo para un RecordType. El sufijo `Record` evita colisiones de nombres.

**Patrón de escritura por herencia (delegación al padre):**

Los métodos `insert{Tipo}Fields` son estáticos y escriben **solo los campos propios** de ese nivel de la jerarquía. Si el tipo hereda de otro, delegan primero al método estático `insert{Padre}Fields` del Writer del paquete correspondiente. El método de instancia `writeObject` despacha al `insert{Tipo}Fields` correcto según el eType.

```
exampleWriter.writeObject(obj)                          ← método de instancia
  └── ExampleJSONWriter::insertQuxFields(obj, json, serializer)  ← estático
        ├── ExampleJSONWriter::insertBazFields(obj, json, serializer)  ← delega al padre
        │     └── (inserta campos propios de Baz)
        └── (inserta campos propios de Qux: name, dato)
```

**Abstracción de tipos básicos: métodos `put`/`get`**

Para hacer el código generado más portable entre lenguajes y extensible a otros formatos de serialización, la escritura y lectura de tipos básicos se abstrae mediante métodos estáticos `put{Tipo}` y `get{Tipo}` en cada Writer/Reader de paquete.

**Writer — métodos `put{Tipo}` (en `ECoreJSONWriter`, librería Core):**
Los métodos `put{Tipo}` para los tipos básicos del Core (`EBoolean`, `EInt`, `EFloat`, `EString`, `EDateTime`, etc.) se definen en `ECoreJSONWriter` (parte de la librería Core, no generado). Cada `put{Tipo}` recibe un objeto de salida dependiente del formato (`JSONOutput` para JSON), el nombre del campo, y el valor a escribir. Oculta las especificidades del lenguaje y la biblioteca JSON.

```
ECoreJSONWriter (librería Core, métodos estáticos de tipos básicos)
├── static putEBoolean(json, campo, valor)     # Escribe boolean en JSON
├── static putEInt(json, campo, valor)         # Escribe entero en JSON
├── static putEFloat(json, campo, valor)       # Escribe decimal en JSON
├── static putEDouble(json, campo, valor)      # Escribe double en JSON
├── static putEString(json, campo, valor)      # Escribe string en JSON
├── static putEDateTime(json, campo, valor)    # Escribe DateTime como string ISO 8601
└── ... (un método por cada tipo básico del Core)
```

Si un paquete de usuario define tipos básicos propios, su Writer generado (`ExampleJSONWriter`) añadiría los `put{Tipo}` correspondientes.

**Reader — métodos `get{Tipo}` (en `ECoreJSONReader`, librería Core):**
Análogamente, los `get{Tipo}` para tipos básicos del Core se definen en `ECoreJSONReader`. Cada `get{Tipo}` recibe un objeto de entrada dependiente del formato (`JSONInput` para JSON) y el nombre del campo. Devuelve el valor tipado. Controla errores si el valor JSON no es del tipo esperado.

```
ECoreJSONReader (librería Core, métodos estáticos de tipos básicos)
├── static getEBoolean(json, campo): bool      # Lee boolean, error si no es boolean
├── static getEInt(json, campo): int           # Lee entero, error si no es numérico
├── static getEFloat(json, campo): float       # Lee decimal
├── static getEDouble(json, campo): double     # Lee double
├── static getEString(json, campo): string     # Lee string, error si no es string
├── static getEDateTime(json, campo): DateTime # Lee string ISO 8601, convierte a DateTime
└── ... (un método por cada tipo básico del Core)
```

**Ventajas de esta abstracción:**
- **Portabilidad del generador**: El código generado en `insert*Fields` y `extract*Fields` usa siempre el mismo patrón (`putEInt(json, 'campo', $obj->getCampo())`) independientemente del lenguaje destino. Solo cambia la implementación de los `put`/`get`.
- **Control de errores centralizado**: Los `get{Tipo}` validan el tipo JSON recibido y lanzan errores descriptivos en un solo sitio.
- **Abstracción de la biblioteca JSON**: Si se cambia la biblioteca JSON de un lenguaje, solo se modifican los `put`/`get`.
- **Extensibilidad a tipos específicos**: Tipos como `EDateTime` que no tienen representación nativa en JSON se serializan como string ISO 8601 en el `put` y se parsean en el `get`, sin que el código generado necesite saberlo.
- **Reutilización entre formatos**: Para un futuro formato XML, los `insert*Fields` generados serían muy similares — solo cambiarían los `put`/`get` por versiones XML (`putEInt` escribiría `<campo>42</campo>` en lugar de `"campo": 42`). Aproximadamente un 70-80% del código del generador podría compartirse entre formatos.

**Uso en el código generado:**
```php
// En insertBarFields (generado en ExampleJSONWriter):
ECoreJSONWriter::putEBoolean($json, 'aBooleanMember', $obj->getABooleanMember());
ECoreJSONWriter::putEInt($json, 'anIntegerMember', $obj->getAnIntegerMember());
ECoreJSONWriter::putEFloat($json, 'aRealMember', $obj->getARealMember());
ECoreJSONWriter::putEString($json, 'aStringMember', $obj->getAStringMember());

// En extractBarFields (generado en ExampleJSONReader):
$obj->setABooleanMember(ECoreJSONReader::getEBoolean($data, 'aBooleanMember'));
$obj->setAnIntegerMember(ECoreJSONReader::getEInt($data, 'anIntegerMember'));
$obj->setARealMember(ECoreJSONReader::getEFloat($data, 'aRealMember'));
$obj->setAStringMember(ECoreJSONReader::getEString($data, 'aStringMember'));
```

**Reglas de serialización por tipo de miembro:**

| Tipo de miembro | Cardinalidad | Serialización |
|---|---|---|
| BasicType (EBoolean) | Single | `"campo": true` |
| BasicType (EInt, etc.) | Single | `"campo": 42` |
| BasicType (EFloat, etc.) | Single | `"campo": 3.14` |
| BasicType (EString) | Single | `"campo": "texto"` |
| EnumType | Single | `"campo": "label"` (usa `toString()`) |
| RecordType | Single | `"campo": { ... }` (objeto JSON anidado) |
| ClassType (containment) | Single | `"campo": { "eType": ..., ... }` (inline) |
| ClassType (no-containment, owner) | Single | `"campo": "eId-del-referenciado"` |
| ClassType (bidireccional inversa) | Single | **omitido** |
| Cualquier tipo | Optional (?) null | `"campo": null` |
| Cualquier tipo | Array [] | `"campo": [...]` |
| Cualquier tipo | Map {} | `"campo": {"clave": ...}` |

**Validación de cardinalidad de arrays (modo estricto del Writer):**
Cuando el Writer serializa un atributo o referencia con cardinalidad Array que tiene restricciones min/max definidas en el modelo CDML, el Writer **DEBERÁ** verificar que el número de elementos cumple las restricciones antes de emitir el JSON. Si no se cumple, señalar error. En modo no estricto, se serializa sin validación.

#### 2.3 JSONReader (por paquete) — generado en Pipeline 2

Una clase por paquete CDML no-transient. Responsable de deserializar JSON a instancias del modelo. Hereda de `JsonReader` (clase base de la librería Core), lo que permite su registro en el `JSONDeserializer` y la invocación polimórfica de `readObject` y `resolveReferences`. Los métodos `readObject` y `resolveReferences` son **métodos de instancia** (heredados/sobreescritos de `JsonReader`). Los métodos `extract*Fields` y `resolve*References` siguen siendo **estáticos** para permitir la delegación jerárquica cross-package al padre.

**Clase base (librería Core):**
```
JsonReader (abstracta, hereda de EReader)
├── getPrefix(): string                              # Prefijo del paquete
├── readObject(jsonObject, strict): EClass           # Deserializa un objeto JSON (abstracto)
└── resolveReferences(obj, eResource): void          # Resuelve refs de un objeto (abstracto)
```

**Interfaz pública:**

```
ExampleJSONReader extends JsonReader
├── getPrefix(): string                              # Devuelve "Basic.Example"
├── readObject(jsonObject,                           # Crea objeto y despacha a extract*Fields
│        deserializer,
│        processedKeys, strict): EClass
├── resolveReferences(obj, eResource,                # Despacha a resolve*References
│        deserializer): void
├── static extractBarFields(obj, jsonObject,         # Lee SOLO campos propios de Bar
│        deserializer,
│        processedKeys, strict): void
├── static extractBazFields(obj, jsonObject,         # Lee SOLO campos propios de Baz
│        deserializer,
│        processedKeys, strict): void
├── static extractQuxFields(obj, jsonObject,         # Lee campos propios de Qux,
│        deserializer,                               #   delega a extractBazFields (padre)
│        processedKeys, strict): void
├── static resolveBarReferences(obj,                 # Resuelve refs pendientes de Bar
│        eResource, deserializer): void
├── static resolveBazReferences(obj,                 # Resuelve refs pendientes de Baz
│        eResource, deserializer): void
├── static resolveQuxReferences(obj,                 # Resuelve refs de Qux,
│        eResource, deserializer): void              #   delega a resolveBazReferences (padre)
└── static readEstructuraRecord(jsonObject):            # Lee un RecordType
│        Estructura
```

**Mapa de referencias pendientes (en el JSONDeserializer):**

En lugar de estructuras tipadas por tipo, se usa un simple `map<string, string>` almacenado en el `JSONDeserializer`. La clave es `"eId#campo"` (eId del objeto propietario + `#` + nombre del campo de referencia) y el valor es el eId del objeto referenciado (targetEId).

```
pendingRefs: map<string, string>
  "baz-001#simpleBazReference" → "bar-002"
  "baz-001#ownerBazReference"  → "bar-003"
```

Para arrays de referencias, se usa `"eId#campo#índice"`:
```
  "baz-001#simpleBazArray#0" → "bar-004"
  "baz-001#simpleBazArray#1" → "bar-005"
```

Para maps de referencias, se usa `"eId#campo#clave"`:
```
  "baz-001#simpleBazMap#key1" → "bar-006"
```

**Patrón de lectura y resolución por herencia (pull-based, métodos estáticos):**

Cada método `extract{Tipo}Fields` es estático y busca en el objeto JSON **solo los campos que ese nivel de la jerarquía conoce**. Si el tipo hereda de otro, delega al padre. Las referencias no-containment se almacenan en el mapa del deserializer con la convención `"eId#campo"`.

Cada método `resolve{Tipo}References` es estático y resuelve **solo las referencias propias** de ese nivel, con código hardcoded. Cada método sabe exactamente qué campos buscar en el mapa (e.g., `obj.getEId() + "#simpleBazReference"`), busca el targetEId, lo resuelve en el EResource, y llama al setter correspondiente. Si el tipo hereda, delega primero a `resolve{Padre}References`.

```
extractQuxFields → extractBazFields (padre) → almacena eIds en mapa del deserializer
resolveQuxReferences → resolveBazReferences (padre) → busca en mapa con claves hardcoded
```

**Parámetros compartidos:**
- `processedKeys` (array por referencia): conjunto de claves JSON ya procesadas por todos los niveles. Se usa al final para detectar campos desconocidos en modo estricto.

**Algoritmo de la primera pasada:**
1. Parsear el JSON string a un objeto JSON nativo
2. Leer `"eType"` y `"eId"`, añadirlos a `processedKeys`
3. Solicitar al `FactoryRegistry` la creación del objeto (lo registra en EResource)
4. Despachar al método estático `extract{Tipo}Fields` correspondiente según el eType
5. Cada `extract{Tipo}Fields`:
   a. Si el tipo hereda de otro, llamar primero a `extract{Padre}Fields` para que procese los campos heredados
   b. Para cada campo **propio** del tipo (no heredado), buscar la clave en el objeto JSON:
      - Si existe y es atributo básico/enum: asignar via setter, añadir clave a `processedKeys`
      - Si existe y es RecordType: crear instancia y asignar via setter, añadir clave a `processedKeys`
      - Si existe y es referencia containment: usar el `JSONDeserializer` para deserializar el objeto anidado, asignar via setter/add, añadir clave a `processedKeys`
      - Si existe y es referencia no-containment: almacenar `"eId#campo" → targetEId` en el mapa del deserializer, añadir clave a `processedKeys`
      - Si no existe y es campo obligatorio (Single no-opcional) en modo estricto: señalar error
      - Si no existe y es campo opcional: mantener valor por defecto
   c. **Validación de cardinalidad de arrays (modo estricto):** Para cada campo Array con restricciones min/max, verificar el número de elementos
6. **Validación de campos desconocidos (modo estricto):** Comprobar si quedan claves en el JSON que no están en `processedKeys`. Si las hay y el modo es estricto: señalar error. Si el modo es permisivo: ignorar.
7. Devolver el objeto creado

**Algoritmo de la segunda pasada:**
1. Para cada objeto creado en la primera pasada, despachar a `resolve{Tipo}References` según su eType
2. Cada `resolve{Tipo}References`:
   a. Si hereda, delegar primero a `resolve{Padre}References`
   b. Para cada referencia no-containment propia, construir la clave `"eId#campo"`, buscar en el mapa del deserializer, resolver el targetEId en el EResource, y asignar via el setter hardcoded
   c. Si un targetEId no se encuentra en el EResource: señalar error
   d. La API del modelo reconstruye automáticamente el extremo inverso de las referencias bidireccionales

### 3. API propuesta para la librería Core

Las siguientes clases forman parte de la librería Core de cada lenguaje (ver sección 1.1). No son código generado. Los nombres de métodos son orientativos y se ajustarán durante la implementación, ya que parte de este código se generará con el propio generador a partir del modelo `core-types.cdml`.

#### 3.1 EFactoryRegistry

Registro central de factorías por prefijo de paquete. Almacena el `EResource` para la sesión de deserialización.

```
EFactoryRegistry
├── setEResource(eResource: EResource)         # Establece el EResource
├── getEResource(): EResource                  # Obtiene el EResource
├── addToFactories(factory: EPackageFactory)   # Registra factoría por su prefijo
├── create(eType: string, eId: string): EClass # Crea instancia y la registra en EResource
└── findInFactories(prefix: string): PackageFactory?
```

#### 3.2 ESerializer (clase base abstracta)

Clase base abstracta para todos los mecanismos de serialización. `JSONSerializer` hereda de ella.

```
ESerializer (abstracta)
├── getPrefix(): string                        # Prefijo del paquete
├── writeObject(obj: EClass): ...              # Serializa (abstracto, formato-dependiente)
└── write(obj: EClass): string                 # Punto de entrada (abstracto)
```

#### 3.3 JsonWriter (clase base abstracta)

Clase base de la que heredan todos los Writers JSON generados. Hereda de `EWriter`. Define la interfaz que el `JSONSerializer` invoca polimórficamente.

```
JsonWriter extends EWriter (abstracta)
├── getPrefix(): string                        # Prefijo del paquete (e.g., "Basic.Example")
├── write(obj: EClass): string                 # Serializa a JSON string (llama a writeObject)
└── writeObject(obj: EClass): array/json       # Serializa ClassType a array/json (abstracto)
```

#### 3.4 EDeserializer (clase base abstracta)

Clase base abstracta para todos los mecanismos de deserialización. `JSONDeserializer` hereda de ella.

```
EDeserializer (abstracta)
├── getPrefix(): string                              # Prefijo del paquete
├── readObject(jsonObject, strict): EClass           # Deserializa (abstracto)
└── resolveReferences(obj, eResource): void          # Resuelve refs (abstracto)
```

#### 3.5 JsonReader (clase base abstracta)

Clase base de la que heredan todos los Readers JSON generados. Hereda de `EReader`. Define la interfaz que el `JSONDeserializer` invoca polimórficamente.

```
JsonReader extends EReader (abstracta)
├── getPrefix(): string                              # Prefijo del paquete
├── readObject(jsonObject, strict): EClass           # Deserializa un objeto JSON (abstracto)
└── resolveReferences(obj, eResource): void          # Resuelve refs de un objeto (abstracto)
```

#### 3.6 JSONSerializer

Registro central de Writers (`JsonWriter`). Hereda de `ESerializer`. Despacha la serialización al Writer del paquete correcto según el eType del objeto.

```
JSONSerializer extends ESerializer
├── register(writer: JsonWriter)               # Registra Writer por su prefijo
├── writeObject(obj: EClass): array/json       # Despacha al Writer correcto
└── write(obj: EClass): string                 # writeObject + conversión a string JSON
```

#### 3.7 JSONDeserializer

Registro central de Readers (`JsonReader`). Hereda de `EDeserializer`. Despacha la deserialización al Reader del paquete correcto. Almacena el mapa de referencias pendientes.

```
JSONDeserializer extends EDeserializer
├── register(reader: JsonReader)                       # Registra Reader por su prefijo
├── getRegistry(): EFactoryRegistry                    # Acceso al FactoryRegistry
├── readObject(jsonObject, strict): EClass             # Despacha al Reader correcto
├── read(jsonString, strict): EClass                   # Punto de entrada completo
├── addToPendingRefs(key: string, targetEId: string)   # Añade "eId#campo" → targetEId
├── findInPendingRefs(key: string): string?            # Busca en el mapa de pendientes
└── resolveAll()                                       # Segunda pasada: itera objetos del
                                                       #   EResource y despacha resolveReferences
                                                       #   de cada Reader registrado
```

**Mapa de referencias pendientes:** `map<string, string>` con clave `"eId#campo"` → valor `targetEId`. Para arrays: `"eId#campo#índice"`. Para maps: `"eId#campo#clave"`.

**Nota:** Los nombres definitivos de los métodos se ajustarán durante la implementación.

### 4. Reglas de serialización de referencias

#### 4.1 Clasificación de referencias para serialización

Para cada `EReference` serializable, el generador determina su comportamiento:

| Relación CDML | `relationKind` | `target` | Comportamiento Writer | Comportamiento Reader |
|---|---|---|---|---|
| `->` (normal) | Normal | — | Serializa eId como string | Segunda pasada |
| `=>` (containment) | Containment | nombre | Serializa inline | Primera pasada (recursivo) |
| `->>` (owner) | Owner | nombre | Serializa eId como string | Segunda pasada (setter reconstruye inversa) |
| `->` con target (inversa de containment) | Normal | nombre | **Omitida** | No se lee (la API la reconstruye) |
| `->` con target (inversa de owner) | Normal | nombre | **Omitida** | No se lee (la API la reconstruye) |

**Regla para determinar si una referencia se omite:**
Una referencia se omite en la serialización si:
- Tiene un `target` definido, Y
- Su `relationKind` es `Normal` (es decir, es el extremo inverso de una relación containment u owner)

Esto se detecta en el generador consultando `$reference->getTarget()` y `$reference->getRelationKind()`.

#### 4.2 Ejemplo concreto con el modelo `example.cdml`

Dado el modelo:
```
class Baz {
    ownerBazReference ->> parent : Bar;        // Owner, serializa eId
    containmentBazReference => container : Bar; // Containment, serializa inline
}

class Bar {
    parent -> ownerBazReference : Baz;     // Inversa de owner → OMITIDA
    container -> containmentBazReference : Baz; // Inversa de containment → OMITIDA
}
```

JSON resultante de serializar un `Baz`:
```json
{
    "eType": "Basic.Example/Baz",
    "eId": "baz-001",
    "ownerBazReference": "bar-001",
    "containmentBazReference": {
        "eType": "Basic.Example/Bar",
        "eId": "bar-002",
        "aBooleanMember": true,
        "anIntegerMember": 1,
        "aRealMember": 3.14,
        "aStringMember": "Hello world!"
    }
}
```

Nótese que en el JSON del `Bar` anidado (bar-002), los campos `parent` y `container` no aparecen porque son referencias inversas.


### 5. Código generado por lenguaje — Ejemplos

A continuación se muestran ejemplos del código que el generador produciría para el paquete `Basic.Example` del modelo de ejemplo.

#### 5.1 PHP

**ExampleFactory.php**
```php
<?php
namespace Basic\Example;

class ExampleFactory
{
    const PREFIX = 'Basic.Example';

    public function getPrefix(): string
    {
        return self::PREFIX;
    }

    public function create(string $typeName, string $eId, \Ssaezba\DataModelCore\EResource $eResource): \Ssaezba\DataModelCore\EClass
    {
        $obj = match ($typeName) {
            'Bar' => Bar::create(),
            'Baz' => Baz::create(),
            'Qux' => Qux::create(),
            default => throw new \RuntimeException("Unknown type: {$typeName}")
        };
        $obj->setEId($eId);
        $eResource->addToContents($obj);
        return $obj;
    }
}
```

**ExampleJSONWriter.php** (extracto)
```php
<?php
namespace Basic\Example;

class ExampleJSONWriter extends \Ssaezba\DataModelCore\JsonWriter
{
    public function getPrefix(): string
    {
        return 'Basic.Example';
    }

    /**
     * Método de instancia (sobreescrito de JsonWriter).
     * El JSONSerializer invoca este método polimórficamente.
     */
    public function writeObject(\Ssaezba\DataModelCore\EClass $obj): array
    {
        $json = [];
        $json['eType'] = $obj->getEType();
        $json['eId'] = $obj->getEId();

        $serializer = $this->getSerializer(); // heredado de JsonWriter

        match ($obj->getEType()) {
            Bar::eType => self::insertBarFields($obj, $json, $serializer),
            Baz::eType => self::insertBazFields($obj, $json, $serializer),
            Qux::eType => self::insertQuxFields($obj, $json, $serializer),
            default => throw new \RuntimeException("Unknown eType: " . $obj->getEType())
        };

        return $json;
    }

    /**
     * Inserta SOLO los campos propios de Bar (no hereda).
     */
    public static function insertBarFields(Bar $obj, array &$json, JSONSerializer $serializer): void
    {
        $json['aBooleanMember'] = $obj->getABooleanMember();
        $json['anIntegerMember'] = $obj->getAnIntegerMember();
        $json['aRealMember'] = $obj->getARealMember();
        $json['aStringMember'] = $obj->getAStringMember();
        // Referencia 'parent' → inversa de owner → OMITIDA
        // Referencia 'container' → inversa de containment → OMITIDA
    }

    /**
     * Inserta SOLO los campos propios de Baz (no hereda de otro ClassType).
     */
    public static function insertBazFields(Baz $obj, array &$json, JSONSerializer $serializer): void
    {
        // Referencia normal (no-containment) → eId
        $ref = $obj->getSimpleBazReference();
        $json['simpleBazReference'] = $ref !== null ? $ref->getEId() : null;
        // Referencia owner → eId
        $ref = $obj->getOwnerBazReference();
        $json['ownerBazReference'] = $ref !== null ? $ref->getEId() : null;
        // Referencia containment → inline via serializer (puede ser de otro paquete)
        $ref = $obj->getContainmentBazReference();
        $json['containmentBazReference'] = $ref !== null ? $serializer->writeObject($ref) : null;
        // ... arrays y maps análogos
    }

    /**
     * Inserta campos propios de Qux. Delega primero a insertBazFields (padre).
     * Si Baz estuviera en otro paquete, sería:
     *   OtroPaqueteJSONWriter::insertBazFields($obj, $json, $serializer);
     */
    public static function insertQuxFields(Qux $obj, array &$json, JSONSerializer $serializer): void
    {
        self::insertBazFields($obj, $json, $serializer);

        $json['name'] = $obj->getName();
        $json['dato'] = self::writeEstructuraRecord($obj->getDato());
    }

    /**
     * Serializa un RecordType. Sufijo Record evita colisiones de nombres.
     */
    public static function writeEstructuraRecord(Estructura $obj): array
    {
        $json = [];
        $json['uno'] = $obj->getUno();
        $json['dos'] = $obj->getDos();
        $json['tres'] = $obj->getTres();
        $json['cuatro'] = Enumerado::toString($obj->getCuatro());
        return $json;
    }
}
```

**ExampleJSONReader.php** (extracto)
```php
<?php
namespace Basic\Example;

class ExampleJSONReader extends \Ssaezba\DataModelCore\JsonReader
{
    public function getPrefix(): string
    {
        return 'Basic.Example';
    }

    /**
     * Método de instancia (sobreescrito de JsonReader).
     * El JSONDeserializer invoca este método polimórficamente.
     */
    public function readObject(
        array $data,
        bool $strict
    ): \Ssaezba\DataModelCore\EClass {
        $deserializer = $this->getDeserializer(); // heredado de JsonReader
        $eType = $data['eType'];
        $eId = $data['eId'];
        $obj = $deserializer->getRegistry()->create($eType, $eId);

        $processedKeys = ['eType', 'eId'];

        match ($eType) {
            Bar::eType => self::extractBarFields($obj, $data, $deserializer, $processedKeys, $strict),
            Baz::eType => self::extractBazFields($obj, $data, $deserializer, $processedKeys, $strict),
            Qux::eType => self::extractQuxFields($obj, $data, $deserializer, $processedKeys, $strict),
            default => throw new \RuntimeException("Unknown eType: {$eType}")
        };

        if ($strict) {
            $unknownKeys = array_diff(array_keys($data), $processedKeys);
            if (!empty($unknownKeys)) {
                throw new \RuntimeException("Unknown fields: " . implode(', ', $unknownKeys));
            }
        }

        return $obj;
    }

    // === PRIMERA PASADA: extract*Fields ===

    public static function extractBarFields(
        Bar $obj, array $data,
        JSONDeserializer $deserializer,
        array &$processedKeys,
        bool $strict
    ): void {
        if (array_key_exists('aBooleanMember', $data)) {
            $obj->setABooleanMember($data['aBooleanMember']);
            $processedKeys[] = 'aBooleanMember';
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field: aBooleanMember");
        }

        if (array_key_exists('anIntegerMember', $data)) {
            $obj->setAnIntegerMember($data['anIntegerMember']);
            $processedKeys[] = 'anIntegerMember';
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field: anIntegerMember");
        }

        if (array_key_exists('aRealMember', $data)) {
            $obj->setARealMember((float)$data['aRealMember']);
            $processedKeys[] = 'aRealMember';
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field: aRealMember");
        }

        if (array_key_exists('aStringMember', $data)) {
            $obj->setAStringMember($data['aStringMember']);
            $processedKeys[] = 'aStringMember';
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field: aStringMember");
        }
    }

    public static function extractBazFields(
        Baz $obj, array $data,
        JSONDeserializer $deserializer,
        array &$processedKeys,
        bool $strict
    ): void {
        $eId = $obj->getEId();

        // simpleBazReference → almacenar en mapa del deserializer
        if (array_key_exists('simpleBazReference', $data) && $data['simpleBazReference'] !== null) {
            $deserializer->addPendingRef("{$eId}#simpleBazReference", $data['simpleBazReference']);
        }
        $processedKeys[] = 'simpleBazReference';

        // ownerBazReference → almacenar en mapa
        if (array_key_exists('ownerBazReference', $data) && $data['ownerBazReference'] !== null) {
            $deserializer->addPendingRef("{$eId}#ownerBazReference", $data['ownerBazReference']);
        }
        $processedKeys[] = 'ownerBazReference';

        // containmentBazReference → via deserializer (puede ser de otro paquete)
        if (array_key_exists('containmentBazReference', $data) && $data['containmentBazReference'] !== null) {
            $child = $deserializer->readObject($data['containmentBazReference'], $strict);
            $obj->setContainmentBazReference($child);
        }
        $processedKeys[] = 'containmentBazReference';
    }

    /**
     * Qux hereda de Baz → delega primero a extractBazFields.
     */
    public static function extractQuxFields(
        Qux $obj, array $data,
        JSONDeserializer $deserializer,
        array &$processedKeys,
        bool $strict
    ): void {
        self::extractBazFields($obj, $data, $deserializer, $processedKeys, $strict);

        if (array_key_exists('name', $data)) {
            $obj->setName($data['name']);
            $processedKeys[] = 'name';
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field: name");
        }

        if (array_key_exists('dato', $data)) {
            $obj->setDato(self::readEstructuraRecord($data['dato']));
            $processedKeys[] = 'dato';
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field: dato");
        }
    }

    // === SEGUNDA PASADA ===

    /**
     * Método de instancia (sobreescrito de JsonReader).
     * El JSONDeserializer invoca este método polimórficamente para cada objeto.
     */
    public function resolveReferences(\Ssaezba\DataModelCore\EClass $obj, \Ssaezba\DataModelCore\EResource $eResource): void
    {
        $deserializer = $this->getDeserializer();
        match ($obj->getEType()) {
            Bar::eType => self::resolveBarReferences($obj, $eResource, $deserializer),
            Baz::eType => self::resolveBazReferences($obj, $eResource, $deserializer),
            Qux::eType => self::resolveQuxReferences($obj, $eResource, $deserializer),
            default => throw new \RuntimeException("Unknown eType: " . $obj->getEType())
        };
    }

    // === resolve*References (estáticos, hardcoded, jerárquicos) ===

    public static function resolveBarReferences(
        Bar $obj, \Ssaezba\DataModelCore\EResource $eResource, JSONDeserializer $deserializer
    ): void {
        // Bar no tiene referencias no-containment → nada que resolver
    }

    /**
     * Resuelve refs de Baz con setters hardcoded.
     * Busca en el mapa del deserializer con claves "eId#campo".
     */
    public static function resolveBazReferences(
        Baz $obj, \Ssaezba\DataModelCore\EResource $eResource, JSONDeserializer $deserializer
    ): void {
        $eId = $obj->getEId();

        $targetEId = $deserializer->getPendingRef("{$eId}#simpleBazReference");
        if ($targetEId !== null) {
            $target = $eResource->findInContents($targetEId);
            if ($target === null) {
                throw new \RuntimeException("Unresolved reference: eId '{$targetEId}'");
            }
            $obj->setSimpleBazReference($target);
        }

        $targetEId = $deserializer->getPendingRef("{$eId}#ownerBazReference");
        if ($targetEId !== null) {
            $target = $eResource->findInContents($targetEId);
            if ($target === null) {
                throw new \RuntimeException("Unresolved reference: eId '{$targetEId}'");
            }
            $obj->setOwnerBazReference($target);
        }

        // ... arrays y maps análogos
    }

    /**
     * Resuelve refs de Qux. Delega primero al padre (Baz).
     */
    public static function resolveQuxReferences(
        Qux $obj, \Ssaezba\DataModelCore\EResource $eResource, JSONDeserializer $deserializer
    ): void {
        self::resolveBazReferences($obj, $eResource, $deserializer);
        // Qux no tiene refs no-containment propias
    }

    public static function readEstructuraRecord(array $data): Estructura
    {
        $obj = Estructura::create();
        if (array_key_exists('uno', $data)) { $obj->setUno($data['uno']); }
        if (array_key_exists('dos', $data)) { $obj->setDos($data['dos']); }
        if (array_key_exists('tres', $data)) { $obj->setTres($data['tres']); }
        if (array_key_exists('cuatro', $data)) { $obj->setCuatro(Enumerado::toEnum($data['cuatro'])); }
        return $obj;
    }
}
```

#### 5.2 C++

**Nota:** Los ejemplos de C++ y Ada son orientativos y deben adaptarse para seguir los mismos patrones que los ejemplos PHP (métodos estáticos, `insert*Fields`/`extract*Fields`/`resolve*References` con delegación jerárquica, uso de `JSONSerializer`/`JSONDeserializer` de la librería Core). Se actualizarán durante la implementación.

**ExampleFactory.hpp** (extracto)
```cpp
#ifndef EXAMPLE_FACTORY_HPP
#define EXAMPLE_FACTORY_HPP

#include "ExampleEPackage.hpp"
#include "EClass.hpp"
#include "EResource.hpp"
#include <string>

namespace Basic::Example {

class ExampleFactory {
public:
    static const std::string PREFIX;

    std::string getPrefix() const;
    ECore::EClass_Ptr create(const std::string& typeName,
                              const std::string& eId,
                              ECore::EResource_Ptr eResource);
};

} // namespace Basic::Example
#endif
```

**ExampleJSONWriter.hpp** (extracto)
```cpp
#ifndef EXAMPLE_JSON_WRITER_HPP
#define EXAMPLE_JSON_WRITER_HPP

#include <nlohmann/json.hpp>
#include "ExampleEPackage.hpp"

namespace Basic::Example {

class ExampleJSONWriter {
public:
    std::string write(ECore::EClass_Ptr obj);
    nlohmann::json writeBar(Bar_Ptr obj);
    nlohmann::json writeBaz(Baz_Ptr obj);
    nlohmann::json writeQux(Qux_Ptr obj);
    nlohmann::json writeEstructura(const Estructura& obj);
};

} // namespace Basic::Example
#endif
```

**ExampleJSONReader.hpp** (extracto)
```cpp
#ifndef EXAMPLE_JSON_READER_HPP
#define EXAMPLE_JSON_READER_HPP

#include <nlohmann/json.hpp>
#include "ExampleEPackage.hpp"
#include "EResource.hpp"
#include "FactoryRegistry.hpp"
#include <vector>

namespace Basic::Example {

struct PendingReference {
    ECore::EClass_Ptr object;
    std::string setterName;
    std::string eId;
    bool isCollection;
    std::string mapKey;
};

class ExampleJSONReader {
public:
    ECore::EClass_Ptr read(const std::string& jsonString,
                            ECore::EResource_Ptr eResource,
                            ECore::FactoryRegistry& registry,
                            bool strict = false);
private:
    std::vector<PendingReference> pendingRefs_;

    ECore::EClass_Ptr readObject(const nlohmann::json& data,
                                  ECore::EResource_Ptr eResource,
                                  ECore::FactoryRegistry& registry,
                                  bool strict);
    void readBarFields(Bar_Ptr obj, const nlohmann::json& data,
                       ECore::EResource_Ptr eResource,
                       ECore::FactoryRegistry& registry, bool strict);
    void readBazFields(Baz_Ptr obj, const nlohmann::json& data,
                       ECore::EResource_Ptr eResource,
                       ECore::FactoryRegistry& registry, bool strict);
    void resolveReferences(ECore::EResource_Ptr eResource);
    Estructura readEstructura(const nlohmann::json& data);
};

} // namespace Basic::Example
#endif
```

#### 5.3 Ada

**basic-example-json_writer.ads** (extracto)
```ada
with Basic.Example.Bar; use Basic.Example.Bar;
with Basic.Example.Baz; use Basic.Example.Baz;
with GNATCOLL.JSON;     use GNATCOLL.JSON;

package Basic.Example.JSON_Writer is

   function Write (Obj : EClass_Access) return String;
   function Write_Bar (Obj : Bar_Access) return JSON_Value;
   function Write_Baz (Obj : Baz_Access) return JSON_Value;
   function Write_Estructura (Obj : Estructura) return JSON_Value;

end Basic.Example.JSON_Writer;
```

**basic-example-factory.ads** (extracto)
```ada
with ECore.EClass;    use ECore.EClass;
with ECore.EResource; use ECore.EResource;

package Basic.Example.Factory is

   Prefix : constant String := "Basic.Example";

   function Get_Prefix return String;
   function Create (Type_Name : String;
                    E_Id      : String;
                    Resource  : EResource_Access) return EClass_Access;

end Basic.Example.Factory;
```

**factory_registry.ads** (extracto)
```ada
with ECore.EClass;    use ECore.EClass;
with ECore.EResource; use ECore.EResource;
with Ada.Containers.Indefinite_Ordered_Maps;

package ECore.Factory_Registry is

   type Factory_Create_Func is access
      function (Type_Name : String;
                E_Id      : String;
                Resource  : EResource_Access) return EClass_Access;

   procedure Register (Prefix  : String;
                       Creator : Factory_Create_Func);

   function Create (E_Type   : String;
                    E_Id     : String;
                    Resource : EResource_Access) return EClass_Access;

end ECore.Factory_Registry;
```


## Modelos de Datos

### Formato JSON canónico

El JSON producido por el Writer sigue un formato determinista:

```json
{
    "eType": "<prefijo.paquete>/<NombreTipo>",
    "eId": "<identificador-único>",
    "<atributo1>": <valor>,
    "<atributo2>": <valor>,
    "<referenciaContainment>": { "eType": "...", "eId": "...", ... },
    "<referenciaOwner>": "<eId-del-referenciado>",
    "<atributoArray>": [<valor1>, <valor2>, ...],
    "<atributoMap>": { "<clave1>": <valor1>, "<clave2>": <valor2>, ... },
    "<refContainmentArray>": [{ "eType": "...", ... }, ...],
    "<refContainmentMap>": { "<clave>": { "eType": "...", ... }, ... },
    "<refNoContainmentArray>": ["<eId1>", "<eId2>", ...],
    "<refNoContainmentMap>": { "<clave>": "<eId>", ... }
}
```

**Orden de las claves:**
1. `"eType"` (siempre primero)
2. `"eId"` (siempre segundo)
3. Atributos y referencias en el orden de declaración del modelo CDML
4. Los miembros heredados del padre aparecen antes que los propios

**Nombres de las claves:**
- Se usa el nombre CDML del miembro tal cual (e.g., `aBooleanMember`, no `a_boolean_member` ni `ABooleanMember`)
- Sin transformaciones de convención del lenguaje destino

### Mapeo de tipos CDML a JSON

| Tipo CDML | Tipo JSON | Ejemplo |
|---|---|---|
| EBoolean | boolean | `true`, `false` |
| EInt, EUInt, EShort, ELong, EByte (y variantes unsigned) | number (entero) | `42` |
| EFloat, EDouble | number (decimal) | `3.14` |
| EString | string | `"texto"` |
| EnumType | string (label) | `"primero"`, `"2"`, `"tres"` |
| RecordType | object | `{"uno": 1, "dos": "hola"}` |
| ClassType (containment) | object (con eType/eId) | `{"eType": "...", ...}` |
| ClassType (no-containment) | string (eId) | `"bar-001"` |
| Cardinalidad ? (null) | null | `null` |
| Cardinalidad [] | array | `[...]` |
| Cardinalidad {} | object (mapa) | `{"clave": ...}` |

### Estructura PendingReference (almacenamiento temporal segunda pasada)

```
PendingReference:
    object      : referencia al objeto que contiene la referencia pendiente
    setter      : nombre del método setter/add a invocar
    eId         : string con el eId del objeto referenciado
    isCollection: boolean indicando si es colección (array/map)
    mapKey      : string opcional con la clave del mapa (solo para Map)
```

### Ejemplo completo de JSON serializado

Dado el modelo de ejemplo con instancias:
- Un `Qux` (hereda de `Baz`) con eId `"qux-001"`, nombre `"Sergio"`
- Un `Bar` contenido por containment con eId `"bar-001"`
- Un `Bar` referenciado por owner con eId `"bar-002"`

```json
{
    "eType": "Basic.Example/Qux",
    "eId": "qux-001",
    "simpleBazReference": "bar-002",
    "ownerBazReference": "bar-002",
    "containmentBazReference": {
        "eType": "Basic.Example/Bar",
        "eId": "bar-001",
        "aBooleanMember": true,
        "anIntegerMember": 1,
        "aRealMember": 3.14,
        "aStringMember": "Hello world!"
    },
    "simpleBazArray": [],
    "ownerBazArray": [],
    "containmentBazArray": [],
    "simpleBazMap": {},
    "ownerBazMap": {},
    "containmentBazMap": {},
    "name": "Sergio",
    "dato": {
        "uno": 2,
        "dos": "adios",
        "tres": false,
        "cuatro": "2"
    }
}
```

Nótese:
- Los campos heredados de `Baz` aparecen antes que los propios de `Qux`
- El `Bar` contenido por containment se serializa inline (sin campos `parent`/`container`)
- El `Bar` referenciado por owner se serializa como su eId
- El `RecordType` `Estructura` se serializa como objeto JSON sin `eType`/`eId`
- El `Enumerado` `segundo` se serializa con su label `"2"`


## Propiedades de Corrección

*Una propiedad es una característica o comportamiento que debe cumplirse en todas las ejecuciones válidas de un sistema — esencialmente, una declaración formal sobre lo que el sistema debe hacer. Las propiedades sirven como puente entre las especificaciones legibles por humanos y las garantías de corrección verificables por máquina.*

### Propiedad 1: Round-trip de serialización/deserialización

*Para cualquier* instancia válida de un ClassType_Serializable con valores arbitrarios en sus atributos y referencias (incluyendo herencia, containment, owner, arrays, maps y RecordTypes anidados), serializar la instancia a JSON mediante el Writer y deserializarla mediante el Reader deberá producir una instancia reconstruida cuyos valores en todos los Atributos_Serializables y Referencias_Serializables sean iguales a los de la instancia original.

**Valida: Requisitos 8.3, 3.1, 3.2, 4.2, 6.2, 7.4, 7.5, 9.5, 9.6, 13.3, 13.4**

### Propiedad 2: Completitud de la serialización (inclusión de miembros serializables y exclusión de transient)

*Para cualquier* instancia de un ClassType_Serializable (incluyendo subclases), el JSON producido por el Writer deberá contener una clave por cada Atributo_Serializable y Referencia_Serializable del tipo (incluidos los heredados del padre), y no deberá contener ninguna clave correspondiente a un atributo o referencia marcado como transient.

**Valida: Requisitos 2.1, 2.2, 2.3, 2.4, 2.5**

### Propiedad 3: Estructura correcta de referencias (containment inline vs eId)

*Para cualquier* instancia de un ClassType_Serializable que contenga referencias serializables, el JSON producido por el Writer deberá serializar las referencias de tipo containment como objetos JSON anidados (con campos `eType` y `eId`), y las referencias no-containment de tipo owner o normal como cadenas JSON conteniendo el eId del objeto referenciado.

**Valida: Requisitos 2.6, 9.1, 9.2**

### Propiedad 4: Omisión de referencias bidireccionales inversas

*Para cualquier* par de referencias bidireccionales entre dos ClassTypes, el JSON producido por el Writer deberá incluir la referencia únicamente desde el lado owner (o containment); el extremo inverso (la referencia con `target` definido y `relationKind` Normal) deberá estar ausente del JSON.

**Valida: Requisitos 2.7, 9.3, 9.4**

### Propiedad 5: Formato JSON canónico (orden y nombres de claves)

*Para cualquier* instancia de un ClassType_Serializable, el JSON producido por el Writer deberá emitir las claves en el siguiente orden: primero `"eType"`, luego `"eId"`, seguidos de los miembros serializables en el orden de declaración del modelo CDML (miembros heredados antes que propios). Los nombres de las claves deberán coincidir exactamente con los nombres de los miembros en el modelo CDML, sin transformaciones de convención del lenguaje destino.

**Valida: Requisitos 8.1, 8.2**

### Propiedad 6: Modo estricto rechaza campos desconocidos, modo permisivo los ignora

*Para cualquier* cadena JSON válida que contenga campos adicionales no correspondientes a ningún miembro serializable del tipo, el Reader en modo permisivo deberá deserializar correctamente ignorando los campos desconocidos, mientras que el Reader en modo estricto deberá señalar un error indicando el campo no esperado.

**Valida: Requisito 3.3**

### Propiedad 7: Resolución correcta de eType por el Registro_Factorías

*Para cualquier* eType válido correspondiente a un ClassType_Serializable registrado, el Registro_Factorías deberá extraer el prefijo de paquete, delegar a la Factoría_Paquete correspondiente, y devolver una instancia del tipo concreto correcto con el eId asignado y registrada en el EResource.

**Valida: Requisitos 12.6, 13.2, 14.3**

### Propiedad 8: Mapeo correcto de tipos CDML a tipos JSON

*Para cualquier* valor de un BasicType o EnumType serializado por el Writer, el tipo JSON resultante deberá corresponder al mapeo definido: EBoolean → JSON boolean, tipos enteros → JSON number (entero), tipos decimales → JSON number (decimal), EString → JSON string, EnumType → JSON string (label del literal).

**Valida: Requisitos 5.1, 5.2, 5.3, 5.4, 6.1**


## Manejo de Errores

### Errores de serialización (Writer)

| Situación | Comportamiento |
|---|---|
| Objeto con eType desconocido pasado a `write()` | Lanzar excepción/error indicando el eType no soportado |
| Referencia no-containment apunta a objeto sin eId | Lanzar excepción indicando que el objeto referenciado no tiene eId asignado |
| Referencia containment es null (cardinalidad obligatoria) | Serializar como `null` (el modelo permite esta situación transitoriamente) |
| Array con número de elementos fuera de rango min/max (modo estricto) | Lanzar excepción indicando la cardinalidad esperada y la actual |

### Errores de deserialización (Reader)

| Situación | Comportamiento |
|---|---|
| JSON inválido (sintaxis) | Lanzar excepción de parseo JSON (delegada a la biblioteca nativa) |
| Campo `"eType"` ausente | Lanzar excepción indicando que falta el campo eType |
| Campo `"eId"` ausente | Lanzar excepción indicando que falta el campo eId |
| eType con prefijo de paquete no registrado | Lanzar excepción desde el Registro_Factorías indicando paquete no registrado |
| eType con nombre de tipo desconocido en la factoría | Lanzar excepción desde la Factoría_Paquete indicando tipo desconocido |
| Valor de EnumType no corresponde a ningún literal | Lanzar excepción indicando valor de enumerado inválido |
| Campo desconocido en modo estricto | Lanzar excepción indicando campo no esperado |
| Campo desconocido en modo permisivo | Ignorar silenciosamente |
| Campo requerido (Single no-opcional) ausente en modo estricto | Lanzar excepción indicando el campo requerido que falta |
| Campo requerido ausente en modo permisivo | Mantener valor por defecto del constructor `create` (no es error) |
| Array con número de elementos fuera de rango min/max (modo estricto) | Lanzar excepción indicando la cardinalidad esperada y la actual |
| eId no resuelto en segunda pasada | Lanzar excepción indicando referencia no resuelta con el eId |
| Tipo de valor JSON incompatible con el tipo del atributo | Lanzar excepción indicando tipo incompatible |
| Campo opcional ausente | Mantener valor por defecto del constructor `create` (no es error) |

### Estrategia de errores por lenguaje

- **PHP**: Excepciones `\RuntimeException` con mensajes descriptivos
- **C++**: Excepciones `std::runtime_error` con mensajes descriptivos
- **Ada**: Excepciones `Constraint_Error` o excepciones definidas en el paquete de serialización con mensajes descriptivos

## Estrategia de Testing

### Enfoque dual: tests unitarios + tests basados en propiedades

La estrategia de testing combina tests unitarios para casos específicos y tests basados en propiedades (PBT) para verificar propiedades universales.

### Tests basados en propiedades (PBT)

**Biblioteca**: PHPUnit con una biblioteca PBT para PHP (e.g., `eris/eris` o generadores personalizados sobre PHPUnit).

**Configuración**: Mínimo 100 iteraciones por propiedad.

**Generadores necesarios:**
- Generador de instancias aleatorias de cada ClassType_Serializable con valores aleatorios en atributos
- Generador de grafos de objetos con relaciones containment, owner y normal
- Generador de RecordTypes con valores aleatorios
- Generador de valores de EnumType aleatorios
- Generador de cadenas JSON con campos extra (para test de modo estricto/permisivo)

**Tests PBT a implementar:**

Cada propiedad del diseño se implementa como un test PBT:

1. **Feature: json-serialization, Property 1: Round-trip** — Generar instancias aleatorias, serializar, deserializar, comparar
2. **Feature: json-serialization, Property 2: Completitud** — Generar instancias, serializar, verificar presencia/ausencia de claves
3. **Feature: json-serialization, Property 3: Estructura de referencias** — Generar grafos con containment/owner, serializar, verificar tipos JSON de cada referencia
4. **Feature: json-serialization, Property 4: Omisión de inversas** — Generar pares bidireccionales, serializar, verificar ausencia de inversas
5. **Feature: json-serialization, Property 5: Formato canónico** — Generar instancias, serializar, verificar orden y nombres de claves
6. **Feature: json-serialization, Property 6: Estricto/permisivo** — Generar JSON con campos extra, deserializar en ambos modos
7. **Feature: json-serialization, Property 7: Resolución de eType** — Generar eTypes aleatorios válidos, verificar creación correcta
8. **Feature: json-serialization, Property 8: Mapeo de tipos** — Generar valores de cada BasicType/EnumType, serializar, verificar tipo JSON

### Tests unitarios

**Casos específicos a cubrir:**
- Serialización de cada tipo básico con valores límite (0, -1, MAX_INT, cadena vacía, cadena con caracteres especiales/unicode)
- Serialización de enumerados con cada literal
- Serialización de RecordType anidado en RecordType
- Serialización de herencia (Qux hereda de Baz)
- Serialización de arrays vacíos y maps vacíos
- Serialización de referencia opcional null
- Deserialización con campo opcional ausente (verifica valor por defecto)
- Error: eType no registrado
- Error: eId no resuelto en segunda pasada
- Error: valor de enum inválido
- Error: campo desconocido en modo estricto

### Tests de integración

- Generar código para el modelo `examples/basic-2/example.cdml` en los tres lenguajes
- Verificar que los ficheros generados compilan/se parsean correctamente
- Ejecutar round-trip en PHP con instancias del modelo de ejemplo
- Verificar que el JSON producido por PHP es idéntico al que produciría C++ y Ada (interoperabilidad)

### Cobertura de requisitos

| Requisito | Tipo de test |
|---|---|
| R1 (separación) | Smoke: verificar ficheros separados |
| R2 (serialización ClassType) | PBT: Properties 1, 2, 3 |
| R3 (deserialización ClassType) | PBT: Properties 1, 6 |
| R4 (RecordType) | PBT: Property 1 (round-trip incluye RecordTypes) |
| R5 (BasicType) | PBT: Property 8 |
| R6 (EnumType) | PBT: Property 8 + edge case enum inválido |
| R7 (cardinalidades) | PBT: Property 1 (round-trip incluye arrays/maps) |
| R8 (interoperabilidad) | PBT: Properties 1, 5 |
| R9 (referencias) | PBT: Properties 3, 4 |
| R10 (todos los lenguajes) | Smoke + integración |
| R11 (transient) | Unit: verificar exclusión |
| R12 (factorías) | PBT: Property 7 + unit |
| R13 (EResource) | PBT: Properties 1, 7 |
| R14 (registro central) | PBT: Property 7 + edge case prefijo no registrado |
