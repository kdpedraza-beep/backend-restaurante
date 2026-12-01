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
