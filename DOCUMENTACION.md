# Documentación de endpoints - Backend del restaurante

Todos los microservicios responden en JSON con este formato:

```json
{ "success": true, "message": "Texto descriptivo", "data": { } }
```

`data` solo aparece cuando hay información que devolver.

Los endpoints protegidos requieren el encabezado:

```
Authorization: Bearer <token>
```

---

## ms-auth (puerto 8081, base de datos `ms_auth_db`)

| Método | Ruta | Protegido | Descripción |
|---|---|---|---|
| GET | `/` | No | Verifica que el servicio esté en funcionamiento |
| POST | `/auth/login` | No | Inicia sesión y genera un token |
| POST | `/auth/logout` | Sí | Cierra la sesión e invalida el token |
| GET | `/auth/validar` | Sí | Comprueba que el token siga vigente |

### POST /auth/login

Cuerpo:

```json
{ "usuario": "admin", "contrasena": "admin123" }
```

El campo `usuario` acepta el nombre de usuario o el correo.

Respuestas:

| Código | Cuándo |
|---|---|
| 200 | Credenciales correctas. Devuelve `data.token` y `data.usuario` |
| 400 | Falta el usuario o la contraseña |
| 401 | Credenciales incorrectas |
| 403 | El usuario está inactivo |

### POST /auth/logout

Pone `token = NULL` y `sesion_activa = false` en el usuario.

| Código | Cuándo |
|---|---|
| 200 | Sesión cerrada |
| 401 | Token ausente, inválido o con sesión inactiva |

### GET /auth/validar

| Código | Cuándo |
|---|---|
| 200 | Token válido. Devuelve `data.usuario` |
| 401 | Token ausente, inválido o con sesión inactiva |

---

## ms-productos (puerto 8083, base de datos `ms_productos_db`)

Todas las rutas requieren `Authorization: Bearer <token>` (el token se obtiene en ms-auth).
El middleware valida que el token exista y que la sesión esté activa, consultando la tabla
`usuarios` de `ms_auth_db` con una conexión de solo lectura.

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/` | Verifica que el servicio esté en funcionamiento (sin token) |
| GET | `/categorias` | Lista las categorías |
| GET | `/productos` | Lista los productos (con su categoría) |
| GET | `/productos?categoria_id=2` | Filtra por id de categoría |
| GET | `/productos?categoria=Postres` | Filtra por nombre de categoría |
| GET | `/productos?disponible=1` | Filtra por disponibilidad (`1` o `0`) |
| GET | `/productos/{id}` | Consulta un producto |
| POST | `/productos` | Crea un producto |
| PUT | `/productos/{id}` | Edita un producto (solo cambia los campos enviados) |
| DELETE | `/productos/{id}` | Elimina un producto |

### POST /productos

Cuerpo:

```json
{
  "nombre": "Nachos con queso",
  "descripcion": "Nachos con queso fundido",
  "precio": 15000,
  "categoria_id": 1,
  "disponible": true
}
```

`descripcion` y `disponible` son opcionales (`disponible` es `true` por defecto).

### Validaciones

- El precio debe ser mayor a cero.
- El nombre no puede estar vacío.
- No se permiten productos duplicados (mismo nombre, sin distinguir mayúsculas).
- La categoría debe existir.

### Códigos de respuesta

| Código | Cuándo |
|---|---|
| 200 | Consulta, edición o eliminación correcta |
| 201 | Producto creado |
| 401 | Token ausente, inválido o con sesión inactiva |
| 404 | El producto no existe |
| 422 | Datos inválidos. `data.errores` indica el mensaje de cada campo |
