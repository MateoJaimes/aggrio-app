# Navegación de producción por tareas

Los módulos comparten `frontend/src/app/features/production/production-workspace.ts`, con su plantilla y estilos. Las opciones se presentan en grupos de tareas; solo se muestran las secciones del grupo activo.

| Módulo | Grupos |
| --- | --- |
| Mis cultivos | Cultivos y siembras; Seguimiento; Preparar la siembra |
| Trabajo del día | Trabajo en campo; Cosecha y entrega |
| Mi dinero | Resumen y presupuesto; Gastos; Ventas y pagos |
| Datos de mi finca | Mi finca; Suelo y agua; Documentos y opciones |
| Sanidad del cultivo | Problemas detectados; Medidas y tratamientos; Revisiones y resultados |

El grupo activo se deriva de la sección de la URL. Cambiar de grupo vuelve a la última sección visitada en ese grupo, o a su primera opción si todavía no se visitó. Los grupos de una sola sección no repiten una segunda fila de navegación.

La finca, lote y cultivo seleccionados permanecen visibles en el resumen. **Cambiar selección** despliega los mismos filtros existentes. Si se incluyen archivados, se indica también cuando los filtros están plegados. Cambiar de grupo no reinicia el contexto de trabajo.

Las listas vacías muestran una sola acción principal. La búsqueda, exportación, cabeceras de tabla y paginación aparecen cuando tienen registros o hay una búsqueda activa. La ayuda sanitaria se puede desplegar cuando se necesita.

Las rutas, claves internas, operaciones y reglas de validación se conservan. Al añadir una sección, mantener sincronizados los grupos de este componente y las secciones de `Production.areas`; las pruebas comprueban el acceso a las opciones de los cinco módulos.

## Presentación de las vistas

`ProductionRecords` reúne el título, la acción principal, búsqueda, descarga y registros en un solo panel. En computador se presenta una tabla; en celular cada fila distribuye nombre, fecha, estado o valor y acciones sin obligar a desplazar horizontalmente la página. Las opciones de detalle, edición, seguimiento sanitario y nuevas siembras conservan sus destinos y restricciones. Una búsqueda sin coincidencias permite limpiarla desde el estado vacío.

`ProductionAccounts` presenta inversión de producción, ventas y ganancia en un resumen conjunto. El total con equipos se diferencia debajo, y los pagos recibidos y pendientes tienen su propio espacio. Los importes mantienen los decimales y las cifras provienen del mismo informe existente. Las comparaciones e informes adicionales permanecen desplegables.

La ayuda sanitaria se encuentra después de los registros. Los grupos, filtros y orden de los menús de `ProductionWorkspace` se conservan.
