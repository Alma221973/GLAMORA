# Sistema visual de GLAMORA

| Uso | Claro | Oscuro |
| --- | --- | --- |
| Fondo | Marfil | Negro suave |
| Superficie | Blanco cálido | Café oscuro |
| Texto | Negro suave | Marfil |
| Acción principal | Café espresso | Rosa nude |
| Foco | Ciruela | Lavanda |

La paleta definitiva se define en `backend/public/glamora.css`. El taupe se usa en bordes de controles. La lavanda sirve para acciones secundarias y la lavanda muy clara para superficies suaves. El lila, el nude y el oliva distinguen detalles decorativos. Los estados de mensaje deben incluir texto además del color.

Los títulos usan Baskerville, Palatino o Georgia según la disponibilidad local. El cuerpo usa la fuente del sistema a partir de 16 px. Los márgenes laterales y el espaciado de secciones son fluidos. La portada pasa de una a dos columnas a partir de 48 rem.

Los layouts público y administrativo extienden `layouts.base`. El layout administrativo es una plantilla para futuras páginas protegidas. Ambos comparten el selector de tema, que parte de la preferencia del sistema y guarda la selección del visitante en el navegador.

El catálogo y la tienda pueden reutilizar `.card`, `.button`, `.button-primary`, `.button-secondary` y `.button-outline`. Para reservaciones y administración están disponibles `.field`, `.control`, `.field-help`, `.table-scroll`, `.table` y `.notice`. Usa etiquetas visibles en formularios, encabezados semánticos en tablas y mensajes explícitos. Para un aviso dinámico usa `role="status"` o `role="alert"` según la urgencia.

La recepción es una visualización conceptual generada para este avance. La portada identifica la imagen como ilustrativa.

## Criterios para los módulos

- Permite abrir una ficha y editar desde el listado cuando la política lo autorice. Después de guardar, confirma el resultado y ofrece un siguiente paso directo.
- Marca los campos obligatorios y opcionales. Aplica tipos, autocompletado y límites HTML. Valida siempre en el servidor, conserva la entrada y vincula los errores en español con sus campos. Enfoca el primer error al volver del servidor.
- Usa la confirmación solo para acciones que la necesitan, como eliminar. Mantén mensajes visibles y comprensibles sin depender del color ni de JavaScript.
- Reutiliza los estilos compartidos. Comprueba el foco y el teclado, ambos temas y la presentación en móvil, tableta y escritorio.
- Prueba operaciones, datos inválidos y permisos antes de dar por terminado cada módulo.
