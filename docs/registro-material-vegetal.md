# Material vegetal al registrar cultivos

El selector **Lote de material vegetal** muestra registros reales de la misma finca. No es un catálogo de tipos de semilla: identifica el lote usado y conserva su proveedor, variedad y referencia de origen.

Si está vacío, usa **Registrar material vegetal** junto al selector. Si todavía no existe la variedad, usa **Registrar variedad** dentro del formulario de material. Al guardar cada registro se vuelve al formulario anterior y se selecciona automáticamente el registro creado. **Volver** conserva los datos del formulario anterior sin guardar el formulario actual.

El cultivo conserva el nombre, lote, tipo y los demás datos ya escritos durante este recorrido. La especie y la variedad se completan a partir del material seleccionado. Los materiales y perfiles de variedad se consultan por finca, independientemente del lote o cultivo seleccionado en los filtros.

El origen del material de un cultivo ya registrado mantiene las restricciones de trazabilidad existentes; el acceso de creación contextual se ofrece para nuevos registros.

Validación: pruebas de cancelación, selección automática, conservación del borrador, errores de API y alcance por finca. Se verificó también el recorrido real Angular → API Laravel → SQLite temporal, registrando variedad, material y cultivo y comprobando sus relaciones y proveedor, sin añadir registros a la base de datos del usuario.
