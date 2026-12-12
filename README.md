# GLAMORA
Proyecto final de la clase "Programación Web" IIIPAC 2026

## Probar la autenticación API con Postman

La API REST v1 usa tokens personales de Laravel Sanctum. La portada y el panel Blade siguen usando sesiones web.

1. Desde `backend/`, inicia Laravel con `& 'C:\php84\php.exe' artisan serve --host=127.0.0.1 --port=8000`.
2. Importa [la colección GLAMORA API v1](postman/GLAMORA.postman_collection.json) en Postman.
3. Conserva `base_url` en `http://127.0.0.1:8000` o ajústala al servidor local. Define `email` y `password` solo en un entorno local o en valores locales de Postman, usando una cuenta existente. Evita compartir o exportar esos valores.
4. Ejecuta **Login**. Copia `access_token` de la respuesta a la variable local `token`. El token vence a las dos horas y debe tratarse como una contraseña.
5. Ejecuta **Me** con ese Bearer. Debes recibir el nombre, correo y rol de la cuenta.
6. Ejecuta **Logout** con el mismo Bearer. Vuelve a ejecutar **Me** para confirmar que devuelve `401`. Borra el valor local de `token`.

| Método y ruta | Resultado esperado |
| --- | --- |
| `POST /api/v1/login` | `200` con token y perfil. `401` para credenciales incorrectas, `422` para datos inválidos y `429` desde la séptima solicitud en un minuto. |
| `GET /api/v1/me` | `200` con perfil si el token tiene `profile:read`. |
| `POST /api/v1/logout` | `200` si el token tiene `token:revoke`. Revoca únicamente el token usado en la solicitud. |

En las rutas protegidas, un token ausente, inválido, vencido o revocado devuelve `401`. Un token válido sin la capacidad necesaria recibe `403`. El límite protegido es de 60 solicitudes por minuto por usuario. Usa `Accept: application/json`, más `Content-Type: application/json` para el cuerpo de login. Las rutas protegidas reciben `Authorization: Bearer <token>`. Para probar el rechazo sin token, selecciona **No Auth** y elimina cualquier encabezado de autorización manual.

Los cuatro roles reportan su identidad mediante **Me**. El login API concede al administrador las capacidades de lectura, escritura y administración de Clientes, y a recepción/caja las de lectura y escritura. La API también comprueba el rol actual mediante la política del módulo. Inicia sesión de nuevo si el token se emitió antes de agregar estas capacidades.

## Módulo Clientes

En la web, abre [el directorio](http://127.0.0.1:8000/admin/clientes). El directorio y la papelera permiten buscar por nombre, teléfono o correo, filtrar por fechas de registro y elegir 10, 20 o 50 fichas por página. En **Papelera**, el administrador puede restaurar una ficha eliminada. Restaurarla conserva el creador, limpia el autor del borrado y registra al restaurador como último editor.

En Postman, abre la carpeta **Clientes** de la colección:

1. Obtén un token nuevo mediante **Login** con una cuenta administradora o de recepción/caja.
2. Ejecuta **Crear cliente**. Copia `data.id` a la variable `cliente_id`.
3. Prueba **Listar clientes**, **Consultar cliente** y **Actualizar cliente**. En el listado puedes habilitar `q`, `fecha_desde` y `fecha_hasta`. Consulta `links` y `meta` para la paginación.
4. Con una cuenta administradora, ejecuta **Eliminar cliente** (`204`). La consulta individual devolverá `404` y la ficha aparecerá en **Papelera de clientes**. Ejecuta **Restaurar cliente** (`200`) y repite la consulta.

| Método | Ruta | Resultado |
| --- | --- | --- |
| GET | `/api/v1/clientes` | `200`, listado de activos |
| POST | `/api/v1/clientes` | `201`, ficha creada |
| GET | `/api/v1/clientes/{cliente}` | `200`, ficha activa |
| PUT | `/api/v1/clientes/{cliente}` | `200`, ficha actualizada |
| DELETE | `/api/v1/clientes/{cliente}` | `204`, borrado suave, solo administrador |
| GET | `/api/v1/clientes/papelera` | `200`, listado de eliminados, solo administrador |
| POST | `/api/v1/clientes/{cliente}/restaurar` | `200`, ficha restaurada, solo administrador |

Una solicitud sin token válido recibe `401`. Con token pero sin permisos o capacidades recibe `403`. Las fichas inexistentes o fuera del estado exigido reciben `404` y los datos o criterios inválidos reciben `422`.

### Datos de demostración

Cuando autorices cargar datos ficticios en MySQL local, desde `backend/` y con las dependencias de desarrollo de Composer instaladas, ejecuta solo `ClienteDemoSeeder`:

```powershell
& 'C:\php84\php.exe' artisan db:seed --class=ClienteDemoSeeder
```

Requiere una cuenta administradora existente `admin@glamora.test` para registrar el autor. Prepara 20 clientes con direcciones de demostración en `example.test`. Si una dirección de esa serie existe, incluso en la papelera, conserva esa ficha sin modificarla. Ejecuta el seeder únicamente en el entorno local de demostración.

## Módulo Empleados

Abre [el directorio de empleados](http://127.0.0.1:8000/admin/empleados). Administración puede gestionar fichas, vincular cuentas con rol empleado y restaurar desde la papelera. Recepción consulta nombre y cargo de empleados activos. Los filtros de estado y fecha de ingreso son administrativos. Empleado y cliente quedan fuera del directorio.

En Postman, inicia sesión para obtener un token nuevo y abre **Empleados**. Como administrador, crea una ficha, copia `data.id` a `empleado_id` y prueba el listado, la consulta y la edición. Elimina la ficha (`204`), comprueba que aparece en **Papelera de empleados** y restáurala (`200`). Las capacidades de Empleados se agregan al emitir tokens nuevos, sin cambiar la sesión Blade.

Para vincular una cuenta, un administrador puede enviar su identificador en `user_id`. Debe ser una cuenta existente con rol `empleado` y estar disponible, incluso considerando las fichas en papelera. Enviar `null` desvincula la cuenta. La ficha restaurada conserva su estado laboral.

Para cargar los 12 empleados ficticios cuando lo autorices, desde `backend/` y con las dependencias de desarrollo instaladas:

```powershell
& 'C:\php84\php.exe' artisan db:seed --class=EmpleadoDemoSeeder
```

El seeder requiere la cuenta administrativa local `admin@glamora.test` para la auditoría. Conserva las fichas existentes, incluidas las de demostración que estén en papelera.

## Módulo Servicios

- [Catálogo público](http://127.0.0.1:8000/servicios) con servicios activos, precios en lempiras y duración en minutos.
- [Directorio interno](http://127.0.0.1:8000/admin/servicios) con búsqueda por nombre o categoría, filtros y paginación. Administración puede crear, editar, enviar a papelera y restaurar. Recepción y empleados consultan servicios activos.
- En Postman, solicita un token nuevo en **Autenticación → Login**. Con un token administrativo, crea un servicio en la carpeta **Servicios** y guarda `data.id` en `servicio_id`. Prueba consulta, edición, eliminación (`204`), papelera y restauración. La restauración conserva el estado anterior.
- Para subir una imagen usa JPEG, PNG o WebP, hasta 3 MB y 4000 × 4000 px. Para actualizarla por API usa la solicitud multipart con `POST` y `_method=PUT`. Laravel sirve los archivos desde Storage privado, por lo que este módulo no requiere `storage:link`. Los archivos anteriores se conservan para evitar eliminar imágenes compartidas.

Cuando autorices cargar los 15 servicios ficticios en MySQL local, desde `backend/`:

```powershell
& 'C:\php84\php.exe' artisan db:seed --class=ServicioDemoSeeder
```

El seeder usa `admin@glamora.test` para la auditoría y omite pares de categoría y nombre que ya existen, incluso en papelera. Copia las fotografías de las fichas nuevas al disco privado de Laravel. Consulta la [procedencia y licencia de las fotografías de muestra](docs/creditos-fotos-servicios.md).
