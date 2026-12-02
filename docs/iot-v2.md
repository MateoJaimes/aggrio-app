# Integración IoT en CAMPUS AGRO · IA LAB

## V1

En **Mi campo → Finca → Mediciones del lote**, el productor registra y consulta mediciones manuales con tipo, valor, unidad y fecha. La ingesta automática, la administración de dispositivos y los paneles de sensores quedan desactivados. Los datos históricos de sensores se conservan en la base de datos.

## V2

La base técnica conserva el registro de dispositivos, sus claves individuales, la asociación con lotes, la recepción de lecturas y la deduplicación por dispositivo y evento. El backend distingue entre datos de dispositivos y mediciones manuales.

| Referencia | Validación o trabajo de V2 |
| --- | --- |
| C08 y C21 | Probar un ESP32 con firmware real por HTTPS. Comprobar que una clave válida solo permite registrar en su lote, que una clave ausente o revocada se rechaza y que reenviar el mismo evento conserva un solo registro. |
| C20 | Completar la consola Angular para dar de alta, desactivar y rotar las claves de dispositivos. Mostrar la clave nueva una sola vez. |
| C22 | Verificar la consulta y paginación de lecturas históricas, la distinción entre los orígenes y los indicadores de sensores con datos reales. |

Para ensayar la V2 en preproducción, configurar `IOT_ENABLED=true` y `IOT_REQUIRE_DEVICE_KEY=true` en Laravel, recargar su configuración y compilar Angular con `iotEnabled: true` en el archivo de entorno correspondiente. La aceptación se registra tras validar el flujo completo con hardware y los permisos de cada rol.
