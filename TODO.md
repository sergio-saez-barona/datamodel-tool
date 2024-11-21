# Generación de código en PHP

## Flag `transient`

Este *flag* está relacionado con la cualidad de no ser transferible o serializable. 

### Soporte a paquetes `transient`

Indica que todos los tipos del paqute son `transient`

[ ] Poder especificar que el paquete es `transient`. 

### Soporte a tipos `transient`

Indica que ese tipo no se puede transmitir. 
  
[ ] No se genera código para su serialización. 

[ ] Si el paquete que lo contiene es `transient` no será necesario especificar que el tipo es `transient`.

[ ] Las clases pueden ser `transient` de forma explicita o por heredar de una clase `transient`. 

### Soporte a miembros `transient`

[ ] Un atributo o referencia `transient` no se serializará. 
  
[ ] Los atributos y referencias de un tipo `transient` deberán ser `transient` a su vez para indicar que no se pueden transferir/serializar.

[ ] Si el tipo que lo contiene es `transient` o no serializable no será necesario especificar que el atributo o referencia es `transient`.

[ ] Sólo los miembros `transient` pueden ser `readonly` o `readwrite`. Todos los miembros serializables deben poderse leer y escribir mediante los métodos oportunos.

## Métodos de acceso a atributos y referencias

[ ] Los métodos de acceso (getters/setters) se deben declarar final para que nadie lso sobreescriba

## Código de inicialización de clases

### Código de inicialización de atributos

[x] Inicialización inline con tipos básicos y enumerados.

[x] Inicialización explicita con data types definidos *in situ*.

[x] Un atributo sólo se puede inicializar *inline* o mediante una inicialización explicita, pero no ambas.

[x] Los atributos de tipo DatType que tengan una inicialización explicita no inicializarán el miembro a null

### Código de inicialización de referencias

Las referencias se pueden inicializar para *apuntar* a una clase nueva (vacía) o a un objeto inicializado.

[x] Inicialización *inline* con instancias vacías.

[x] Una referencia sólo se puede inicializar *inline* o mediante una inicialización explicita, pero no ambas.

[x] Las referencias que tengan una inicialización *inline* o explicita no inicializarán el miembro a null

[x] Inicialización explicita con objetos definidos *in situ*. 

[x] En una relación bidireccional sólo se puede inicializar el lado del contenedor o del propietario.

[x] Inicialización de listas de objetos.

