# Seguridad: Inyección SQL (SQLi) y Cross-Site Scripting (XSS)

## 1. Inyección SQL (SQLi)

### ¿Qué es?
Un ataque de **inyección SQL** ocurre cuando datos controlados por el usuario (por ejemplo un parámetro de búsqueda `?q=`, un `slug` o un campo de formulario) se concatenan directamente dentro de una consulta SQL sin parametrizar. El atacante puede insertar sintaxis SQL (`' OR '1'='1`, `UNION SELECT`, `; DROP TABLE ...`) para alterar la lógica de la consulta, leer información no autorizada o modificar/eliminar registros.

### ¿Cómo se evita?
1. **Sentencias preparadas (consultas parametrizadas):** separar el código SQL de los datos usando marcadores (`:q_title`, `:slug`, etc.) con `PDO::prepare()` y `execute()`. El motor de base de datos trata los valores estrictamente como datos, nunca como instrucciones SQL.
2. **Desactivar la emulación de prepares en PDO:** configurar `PDO::ATTR_EMULATE_PREPARES => false` para que MySQL prepare las sentencias de forma nativa.
3. **Lista blanca (*whitelist*) para identificadores dinámicos:** los nombres de columnas o direcciones en `ORDER BY` no pueden parametrizarse; deben validarse contra un conjunto cerrado de valores permitidos.
4. **Principio de menor privilegio y errores genéricos:** no exponer mensajes ni trazas SQL al cliente en producción.

### Aplicación en este proyecto
- **`app/Core/Database.php`:** configura `PDO::ATTR_EMULATE_PREPARES => false` y `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`.
- **`app/Repositories/PdoBookRepository.php`:** todas las consultas (`search`, `findBySlug`, `findByTitleAndAuthor`, `create`, `update`) usan sentencias preparadas con parámetros nombrados. En `search()`, los comodines `\` `%` `_` de `LIKE` se escapan antes de armar el patrón y el ordenamiento (`ORDER BY`) se resuelve mediante un `match` cerrado (`precio-asc`, `precio-desc`, `titulo-asc`, `titulo-desc`).
- **`app/Repositories/PdoOrderRepository.php`:** `create()` inserta en `orders` y `order_items` mediante sentencias preparadas dentro de una transacción.

---

## 2. Cross-Site Scripting (XSS)

### ¿Qué implica?
Un ataque **XSS** ocurre cuando una aplicación incluye datos no confiables en una página web sin validarlos ni escaparlos correctamente. Esto permite que un atacante inyecte código JavaScript malicioso (por ejemplo `<script>...</script>` o atributos como `onerror=...`) que se ejecuta en el navegador de otros usuarios con sus mismos permisos: puede leer el DOM, realizar acciones en nombre de la víctima o exfiltrar información de la sesión.

### ¿Cómo se evita?
1. **Escape contextual automático en todas las salidas:** convertir caracteres especiales HTML (`&`, `<`, `>`, `"`, `'`) en entidades seguras (`&amp;`, `&lt;`, `&gt;`, `&quot;`, `&#039;`) antes de insertarlos en el HTML.
2. **Evitar `innerHTML` con strings sin escapar** y validar esquemas de URLs (`http://` / `https://`) para bloquear `javascript:`.
3. **Cookies de sesión `HttpOnly`:** aunque ocurriera un XSS, JavaScript no puede leer la cookie de autenticación (`document.cookie`).
4. **Validación estricta en el servidor:** rechazar formatos inesperados en la entrada (por ejemplo `Validator` + constantes en `Book` y `Order`, y validación real de imágenes en `CoverImage`).

### Aplicación en este proyecto
- **Frontend (`PAW--Frontend--TP1/js/html.js`):** todas las vistas usan la *tagged template* `html\`...\``, que escapa automáticamente cada valor interpolado `${...}` (y los `innerHTML` existentes en `catalogo.js` e `inicio.js` siempre reciben `String(html\`...\`)`). Además, `urlTapa()` solo acepta URLs `http://` o `https://` o nombres de archivo codificados con `encodeURIComponent()`.
- **Backend Twig (`app/Core/View.php`):** Twig está configurado con `'autoescape' => 'name'` y `'strict_variables' => true`, escapando automáticamente cualquier plantilla `.html.twig`.
- **Autenticación (`config/auth.php`):** el JWT viaja en una cookie `HttpOnly` con `SameSite=Lax`, inaccesible desde JavaScript.
