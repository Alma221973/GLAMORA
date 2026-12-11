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

Los cuatro roles reportan su identidad mediante **Me**. Las capacidades actuales se limitan a consultar el propio perfil y revocar el token usado. Los permisos de negocio se definirán con cada módulo.
