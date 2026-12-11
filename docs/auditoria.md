# Auditoría y borrado suave

Las entidades de negocio que requieran auditoría extenderán `App\Models\ModelBase`. Su migración original incluirá estas columnas:

```php
$table->unsignedBigInteger('created_by');
$table->unsignedBigInteger('updated_by')->nullable();
$table->unsignedBigInteger('deleted_by')->nullable();
$table->timestamps();
$table->softDeletes();
```

Los identificadores tienen el mismo tipo que `users.id` en MySQL. Según la guía, estas columnas de auditoría se definen sin claves foráneas. Las relaciones Eloquent `creador`, `editor` y `eliminador` apuntan a `User` y pueden devolver `null` si no hay responsable asociado disponible. `User` mantiene su propia estructura de autenticación.

En Blade, resuelve el actor con el middleware `auth`. En la API, usa `auth:sanctum`. Aplica las políticas del módulo antes de escribir y pasa al modelo únicamente campos de negocio validados. Deja los campos de auditoría fuera de `$fillable`. Si un modelo hijo redefine `booted()`, debe llamar a `parent::booted()`.

Para borrar o restaurar, recupera una instancia recién leída con `lockForUpdate()` dentro de una transacción de la misma conexión. Usa `onlyTrashed()` para localizar la fila que vas a restaurar. Comprueba el resultado de `delete()` o `restore()` y lanza una excepción si devuelve `false` y hay otras escrituras que revertir. La base ya envuelve ambas operaciones en transacciones y guarda juntos `deleted_by` y `deleted_at`. Si una excepción revierte una transacción, vuelve a leer la fila antes de reutilizar la instancia. Las consultas normales muestran activos, `onlyTrashed()` permite construir la papelera y `withTrashed()` incluye ambos estados.

El modelo rechaza `save()`, `delete()` y `restore()` sin actor o con los eventos desactivados. También rechaza el borrado físico por instancia. Las operaciones directas del constructor de consultas, como `update`, `delete`, `restore` masivo, `insert`, `upsert`, `forceDelete` y SQL directo, pueden omitir la auditoría o modificar filas físicamente. Los atajos de contador `increment` y `decrement` tampoco garantizan persistir el actor. Usa las operaciones auditadas de instancia. Un borrado suave conserva las restricciones de unicidad y no borra en cascada; cada módulo definirá sus reglas de negocio.

La auditoría conserva el creador y los últimos responsables, sin registrar un historial completo. Al restaurar se limpia el autor del borrado y se registra al restaurador como último editor.
