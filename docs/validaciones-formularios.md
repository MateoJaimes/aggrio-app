# Validaciones visibles en formularios

Los campos usan un borde rojo, un mensaje concreto y `aria-invalid` cuando el valor incumple una regla. Los errores obligatorios se muestran después de interactuar con el campo o intentar enviar. Los valores que superan un límite se señalan al escribir. Al corregirlos, el error desaparece y se recupera el guardado.

`frontend/src/app/shared/field-validation.ts` aplica las reglas a los formularios con `ngModel` y formularios reactivos: mínimos, máximos, incrementos, fechas, formato y validadores existentes. Impide enviar formularios inválidos. Las respuestas de validación del servidor se muestran por campo en Producción y en los formularios administrativos de fincas, lotes, actividades, mediciones y archivos.

## Reglas entre campos

`frontend/src/app/features/production/production-validation.ts` comprueba los límites disponibles con el contexto cargado:

- La suma de las cuatro áreas de la finca no puede superar su superficie total. También se respetan los lotes asignados, incluidos los archivados, al reservar áreas de conservación, infraestructura o sin uso.
- Los lotes respetan el área productiva y la superficie disponible, recuperando su propia superficie al editarlos. Reducir la finca debe respetar sus áreas registradas y la superficie asignada.
- Cultivos, ciclos, riegos y cubiertas respetan la superficie de su lote o cultivo, con conversión de hectáreas a metros cuadrados donde corresponde.
- Las ventas descuentan pérdidas y otras ventas de la cosecha; los abonos respetan el saldo de la venta. Al editar se excluye la operación actual del acumulado.
- Los porcentajes, muestras afectadas, pérdidas y tara respetan sus bases de cálculo. Los repartos descuentan el porcentaje ya distribuido.
- Cantidades positivas, enteros, precisión decimal, importes máximos, totales monetarios y rangos mínimo/máximo se comprueban antes de enviar.
- Las fechas relacionadas respetan el origen de la operación, su vencimiento o el día actual según la regla de cada módulo.

Los errores de otros pasos del asistente ofrecen un botón **Revisar campo** para volver a la sección correspondiente. Los campos opcionales vacíos no generan errores de límites.

## Origen de los límites

`ProductionSchema::field()` expone los límites numéricos básicos junto con el esquema del servidor. `resources/data/measurement-limits.json` es la fuente compartida de rangos técnicos de mediciones para PHP y Angular. Las reglas de negocio siguen siendo obligatorias en el servidor, incluso si se envía una solicitud fuera de la interfaz.

Las comprobaciones locales ayudan a corregir antes de guardar. Los cambios simultáneos en saldo, inventario, fechas o contexto se verifican nuevamente en el servidor; este también comprueba historial, permisos, duplicados y otras condiciones que requieren consultar los registros actuales.
