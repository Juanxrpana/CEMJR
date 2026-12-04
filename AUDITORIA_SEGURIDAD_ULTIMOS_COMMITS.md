# Auditoría de seguridad, mejoras y correcciones — últimos commits

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Rama revisada:** `trayect-4`  
**HEAD:** `17d16174`  
**Fecha de revisión:** 2026-12-03  
**Tipo de revisión:** estática sobre código y diffs, con apoyo de pruebas unitarias existentes. No se ejecutaron pruebas de penetración ni cambios en producción.

---

## 1. Resumen ejecutivo

Los últimos commits muestran una dirección correcta en seguridad: se añadieron guardas de rol, se protegió al Superadmin, se restringió la lista negra, se implementó autorización móvil por módulo, se redujo la consulta del perfil a columnas explícitas y se hizo que el total de facturación se recalcule en el servidor.

Sin embargo, la revisión estática encontró **2 hallazgos críticos, 4 altos, 5 medios y 3 bajos**. Los dos más urgentes son:

1. **La tasa de cambio usada para facturar se puede fijar desde el cliente** y el servidor la adopta como si fuera la tasa oficial, lo que permite alterar el total en bolívares.
2. **El código de recuperación de contraseña móvil viaja dentro del JWT que se devuelve al cliente**, por lo que el código deja de ser un segundo factor y puede permitir el cambio de contraseña de otra cuenta si se conocen usuario y correo.

El incidente de facturación con error `1364` no fue un defecto del código nuevo: fue **deriva de esquema** entre la migración `002` (columna `personal_id_personal` nullable) y la base de producción (columna `NOT NULL`). Se corrigió manualmente en el VPS, pero esa corrección todavía no está versionada.

**Conclusión:** no se recomienda declarar el sistema “seguro para producción” hasta cerrar los hallazgos críticos y altos. La alineación con ISO/IEC 27001 es **parcial**; este documento no constituye una certificación ni una auditoría formal.

### 1.1. Conteo por severidad

| Severidad | Cantidad | IDs |
|---|---:|---|
| Crítico | 2 | SEC-01, SEC-02 |
| Alto | 4 | SEC-03, SEC-04, SEC-05, SEC-06 |
| Medio | 5 | SEC-07, SEC-08, SEC-09, SEC-10, SEC-11 |
| Bajo | 3 | SEC-12, SEC-13, SEC-14 |

### 1.2. Lectura rápida para decisión

| Pregunta | Respuesta |
|---|---|
| ¿Los commits recientes empeoraron la seguridad? | No. En general la mejoraron. Varios hallazgos son preexistentes y quedaron más visibles al revisar los flujos tocados. |
| ¿Hay algún hallazgo que bloquee la facturación? | Sí: SEC-01, porque afecta la integridad financiera. |
| ¿Hay algún hallazgo que bloquee el uso móvil? | Sí: SEC-02 y SEC-03, por recuperación de contraseña y revocación de tokens. |
| ¿El 409 de facturación está resuelto? | El síntoma sí, en el VPS. La causa raíz (deriva de esquema) sigue sin migración versionada. |
| ¿Se puede afirmar cumplimiento ISO? | No. Hay controles implementados y evidencia parcial, pero faltan cierres documentados y pruebas. |

---

## 2. Alcance y método

### 2.1. Commits revisados

| Commit | Fecha | Autor | Tema | Área principal |
|---|---|---|---|---|
| `17d16174` | 2026-12-02 | Juanxrpana | Evitar solapamiento de modales | Facturación / UI |
| `4c7a7674` | 2026-12-02 | Juanxrpana | Cambios visuales y estabilización | Insumos / facturación / UI |
| `233679f2` | 2026-12-06 | W. Daniel | Permisos móviles por rol y citas por doctor | Rutas / móvil / citas |
| `986cf79b` | 2026-12-02 | Juanxrpana | Cambios visuales y lista negra | Usuarios / roles / UI |
| `70d3f16d` | 2026-12-01 | Juanxrpana | Cambios de presentación y guardas | Roles / usuarios / bitácora / UI |
| `6e173aa7` | 2026-11-30 | DixonDanielGit | Corrección de vulnerabilidad en perfil | Perfil / datos personales |
| `feda21ec` | 2026-11-28 | DixonDanielGit | Responsive del chat | UI |
| `a6872624` | 2026-11-26 | Tecrato | Mejoras del componente IA | Chat / rutas |
| `3cc5c1a3` | 2026-11-24 | DixonDanielGit | Mejora del módulo de reportes | Reportes |
| `119bb514` | 2026-11-21 | DixonDanielGit | Validación del módulo de facturación | Facturación |
| `ae882685` | 2026-11-20 | Juanxrpana | Suspensión del botón de cédula menor | Pacientes / citas |

> **Observación de trazabilidad:** `233679f2` tiene fecha `2026-12-06`, posterior al HEAD y a la fecha de esta revisión (`2026-12-03`). Conviene verificar el reloj del entorno y la política de fechas de commit. Ver SEC-14.

### 2.2. Archivos y flujos revisados

- Enrutamiento, sesión, JWT y permisos: `src/config/Rutas.php`, `src/config/RateLimiter.php`, `src/config/equivalencias.php`.
- Autenticación y recuperación: `ControllerIniciarSesion.php`, `ControllerRecuperarContr.php`, `ModeloInicioSesion.php`, `ModeloUsuarios.php`.
- Roles, usuarios y lista negra: `ControllerUsuarios.php`, `ControllerRoles.php`, `ModeloRoles.php`, `ModeloUsuarios.php`, `head.php`.
- Facturación y tasa: `ControllerFactura.php`, `ModeloFactura.php`, `ControllerInicio.php`, `src/config/tasaCambio.php`, `src/assets/js/f.js`, `src/assets/js/generic/coversion.js`.
- Móvil: endpoints `*Apk`, `ControllerCitas.php`, `ControllerHospitalizacion.php`, `ControllerPerfil.php`, `ControllerPermisos.php`, `ModeloPermisos.php`, `ModeloInicio.php`.
- Esquema: `database/migraciones/002_factura_integridad.sql`, `003_factura_tipo_cambio.sql`, `README.md`.
- Configuración HTTP: `.htaccess`, `composer.json`, `composer.lock`.
- Pruebas: `tests/ControllerInicioSecurityTest.php`, `tests/conversion_factura_test.php`, `tests/factura_validacion_test.php`, `tests/factura_calculo_test.php`.

### 2.3. Método

1. Revisión de `git log`, `git show` y `git diff` de los commits del alcance.
2. Trazado de flujos de extremo a extremo: formulario → JavaScript → controlador → modelo → base de datos → respuesta.
3. Búsqueda dirigida de patrones de riesgo: sesión, JWT, CSRF, roles, `innerHTML`, `header`, `X-Forwarded-For`, secretos, migraciones.
4. Verificación de sintaxis PHP y ejecución de pruebas unitarias que no dependen de MySQL.
5. Contraste con controles de ISO/IEC 27001:2022, ISO/IEC 27002:2022, ISO/IEC 27799, ISO/IEC 25010 y buenas prácticas OWASP.

### 2.4. Limitaciones

- MySQL local no estuvo disponible (`Connection refused`); no se ejecutaron pruebas de integración contra la base real.
- No se probó la app móvil ni el flujo completo de recuperación en un dispositivo.
- No se ejecutaron herramientas DAST/SAST ni `composer audit`.
- Algunos hallazgos son **preexistentes** y no fueron introducidos por los commits recientes; se incluyen porque afectan los mismos flujos y porque el objetivo es evaluar el estado real del sistema.
- No se modificó código ni se aplicaron migraciones como parte de esta revisión.
- No consta push, PR ni despliegue del estado actual del repositorio.

### 2.5. Pendientes no cubiertos por esta revisión

| Tema | Estado | Nota |
|---|---|---|
| F5 — estado vacío fuera de facturación | Pendiente | Falta confirmar la captura 3 antes de cerrar el ajuste visual. |
| A6 — respaldo / backup | Excluido | Excluido por decisión del usuario; no forma parte de este alcance. |
| Despliegue del estado actual | No consta | No se verificó push, PR ni despliegue. |

---

## 3. Hallazgos de seguridad

> **Convención:** “Preexistente” = ya estaba en el código antes de los commits revisados. “Expuesto por” = el commit no lo creó, pero lo hizo más visible o relevante.

### SEC-01 — La tasa de cambio usada para facturar se puede fijar desde el cliente

| Campo | Valor |
|---|---|
| Severidad | **Crítico** |
| Estado | Abierto (preexistente; el flujo de facturación reciente lo hace más visible) |
| CWE | CWE-472 (External Control of Assumed-Immutable Web Parameter), CWE-840 (Business Logic Errors) |
| OWASP Top 10 | A04:2021 Insecure Design |
| ISO 27001 | A.8.28, A.8.32, A.8.16 |

**Evidencia**

El navegador permite fijar una tasa manual y la envía al servidor:

```js
// src/assets/js/generic/coversion.js:84-92
export const guardarTasaManual = (valor) => {
  // ...
  enviarValorDolar(tasa);
  // ...
};

// src/assets/js/generic/coversion.js:199-203
const enviarValorDolar = (tipo) => {
  fetch("/Inicio/valorDolar/" + tipo)
    .then((r) => r.text())
    .catch((e) => console.warn("No se pudo guardar la tasa en la sesión:", e.message));
};
```

El controlador guarda ese valor en la sesión:

```php
// src/controllers/ControllerInicio.php:131-132
$_SESSION["dolar"] = $tasa;
$_SESSION["dolar_fecha"] = date('Y-m-d');
```

Y `tasaCambioActual()` devuelve la tasa de sesión como si fuera la vigente:

```php
// src/config/tasaCambio.php:21-22
if ($enSesion > 0 && $fechaSesion === $hoy) {
    return $resuelta = $enSesion;
}
```

Finalmente, la facturación usa esa misma tasa como “tasa del servidor”:

```php
// src/modelos/ModeloFactura.php:570-585
$tasaServidor = tasaCambioActual();
$tasaCliente  = (float)($this->tipoCambio ?? 0);
// ...
$desvio = abs($tasaCliente - $tasaServidor) / max($tasaServidor, 0.0001);
if ($tasaServidor > 0 && $desvio > 0.10) {
    throw new \DomainException("La tasa de cambio enviada ... no coincide ...");
}
$tasa = $tasaServidor > 0 ? $tasaServidor : $tasaCliente;
```

**Por qué es crítico:** la validación del 10 % compara la tasa del cliente contra la tasa de sesión, pero ambas pueden ser la misma porque el cliente acaba de fijar la de sesión. Un cajero autenticado puede usar el botón de tasa manual (o la consola) para poner `1` Bs/USD y facturar con importes en bolívares artificialmente bajos. El comprobante y la bitácora quedarían con una tasa que el servidor considera “oficial”. Afecta integridad financiera, auditoría y confianza en los reportes.

**Recomendación (reutilizando lo existente):**

- Mantener `tasaCambioActual()` como única fuente, pero **ignorar la tasa de sesión cuando provenga de una entrada manual**.
- Persistir la tasa oficial del día en una tabla/registro del servidor (o reutilizar `factura.tipo_cambio` como histórico) y recalcular en `ModeloFactura::guardarFactura()` con esa tasa, no con la del POST.
- Si el negocio necesita tasa manual, restringirla a un rol supervisor/administrador, exigir motivo, guardar **tasa oficial** y **tasa aplicada** por separado, y alertar cuando la diferencia supere un umbral.
- No eliminar el botón ni el modal actuales; cambiar solo la fuente de verdad y el permiso.

**Criterio de aceptación:** una factura enviada con una tasa manipulada debe rechazarse o recalcularse con la tasa oficial del servidor; el total persistido no debe coincidir con el manipulado.

---

### SEC-02 — El código de recuperación móvil viaja dentro del JWT

| Campo | Valor |
|---|---|
| Severidad | **Crítico** |
| Estado | Abierto (preexistente) |
| CWE | CWE-522 (Insufficiently Protected Credentials), CWE-640 (Weak Password Recovery) |
| OWASP Top 10 | A02:2021 Cryptographic Failures, A07:2021 Identification and Authentication Failures |
| ISO 27001 | A.5.17, A.8.5, A.8.24, A.8.28 |

**Evidencia**

`verificarUCApk()` genera un código, lo envía por correo y luego lo incluye en el JWT que devuelve al cliente:

```php
// src/controllers/ControllerRecuperarContr.php:339-346
$resetToken = JWT::encode([
    'codigo' => $codigoV,
    'correo' => $correoM,
    'id_usuario' => $res['id_usuario'],
    'exp' => $exp,
], $_ENV['JWT_SECRET'], 'HS256');

echo json_encode(Cifrado::cifrarRespuesta(['ok' => true, 'resetToken' => $resetToken]));
```

El JWT está firmado, pero **no está cifrado**: su payload es base64 y se puede leer. Después, `verificarCodigoApk()` compara el código que envía el cliente contra el código que viene dentro del propio token:

```php
// src/controllers/ControllerRecuperarContr.php:368
$datosToken = JWT::decode($datosInput['resetToken'], new Key($_ENV['JWT_SECRET'], 'HS256'));
if ((string)$datosInput['codigo'] !== (string)$datosToken->codigo) {
    // ...
}
```

**Por qué es crítico:** si un atacante conoce el usuario y el correo de la víctima (datos frecuentes en el entorno clínico), puede solicitar el `resetToken`, decodificar su payload y leer el código sin acceder al correo. Luego obtiene el `verifiedToken` y cambia la contraseña. El correo deja de ser un segundo factor. Además, `cambiarCApk()` no aplica la misma política de contraseña que la web (`cambiarC()`), no limita intentos y no invalida el token verificado después de usarlo.

**Recomendación (reutilizando lo existente):**

- No incluir `codigo` en el token devuelto. Guardar en el servidor el hash del código, el `id_usuario`, el correo, la expiración y los intentos, igual que hace el flujo web en `$_SESSION['recuperacion']` (`generarCodigo()`, `verificarCodigo()`, `cambiarC()`), o en una tabla de recuperación.
- Devolver solo un identificador opaco de recuperación.
- Verificar el código contra el estado del servidor, no contra el token.
- Reutilizar la misma expresión de contraseña de `cambiarC()` y marcar el token como de un solo uso.

**Criterio de aceptación:** decodificar el `resetToken` no debe revelar el código; un código incorrecto debe fallar; el código debe caducar y no reutilizarse.

---

### SEC-03 — Los JWT móviles no se revocan al bloquear al usuario o cambiarle el rol

| Campo | Valor |
|---|---|
| Severidad | **Alto** |
| Estado | Abierto (preexistente; `233679f2` mejora permisos, pero no revocación) |
| CWE | CWE-613 (Insufficient Session Expiration), CWE-269 (Improper Privilege Management) |
| OWASP Top 10 | A01:2021 Broken Access Control, A07:2021 Identification and Authentication Failures |
| ISO 27001 | A.5.15, A.5.16, A.5.18, A.8.2 |

**Evidencia**

El router móvil confía en los claims del JWT y solo valida permisos por rol; no consulta el estado actual del usuario:

```php
// src/config/Rutas.php:141-162
$_SESSION['id_usuario'] = $datosToken->id_usuario;
$_SESSION['id_rol'] = $datosToken->id_rol ?? ($datosToken->rol ?? null);
$_SESSION['id_personal'] = $datosToken->id_personal ?? null;
// ...
$this->validarPermisoMovil($this->controlador, $metodo);
```

El token dura 36 horas:

```php
// src/controllers/ControllerIniciarSesion.php:450
'exp' => time() + (60 * 60 * 36), //36 horas
```

Y la lista negra solo cambia `estado`, sin invalidar el token:

```php
// src/modelos/ModeloUsuarios.php:174-177
$data = ['estado' => 'BLOQUED'];
$sql = 'UPDATE usuario SET estado = :estado WHERE id_usuario = :id';
```

**Por qué es alto:** un usuario bloqueado o degradado de rol puede seguir usando la app móvil con su token anterior hasta 36 horas. La web tiene un control de `token_session`, pero el flujo móvil no lo aplica. Esto incumple el principio de revocación inmediata de derechos de acceso.

**Recomendación (reutilizando lo existente):**

- En `validarPermisoMovil()` o justo antes, consultar `usuario.estado` y el `id_rol` actual en la base (reutilizar `ModeloUsuarios::buscar_por_id()` o una consulta ligera) y rechazar con 401/403 si no está `ACT` o si el rol cambió.
- Invalidar `token_session` (y/o una versión de token) al bloquear, cambiar rol o cambiar contraseña.
- Mantener el TTL actual si el negocio lo exige, pero con revocación efectiva; evaluar un refresh token de menor duración.

**Criterio de aceptación:** al bloquear un usuario, su siguiente petición móvil debe responder 401; al cambiarle el rol, los permisos deben reflejarse en la siguiente petición.

---

### SEC-04 — Un Administrador puede crear o promover un Superadmin

| Campo | Valor |
|---|---|
| Severidad | **Alto** |
| Estado | Abierto (preexistente; `70d3f16d` protege al Superadmin existente, pero no la asignación del rol) |
| CWE | CWE-269 (Improper Privilege Management), CWE-862 (Missing Authorization) |
| OWASP Top 10 | A01:2021 Broken Access Control |
| ISO 27001 | A.5.18, A.8.2, A.8.3 |

**Evidencia**

`registrarAdmin()` acepta el rol que venga en el POST, sin validar que el actor pueda asignar ese rol:

```php
// src/controllers/ControllerUsuarios.php:496
$modeloUsuarios->setIdRol(unhashId($_POST["id_rol"]));
```

La guarda existente solo impide cambiar el propio rol y modificar a un Superadmin existente; no impide **asignar** el rol Superadmin a otra cuenta:

```php
// src/controllers/ControllerUsuarios.php:30-47
function usuariosValidarCambioRol(int $idObjetivo, ?int $nuevoRol): void
{
    // ...
    if ($idObjetivo === (int)($_SESSION['id_usuario'] ?? 0) && $nuevoRol !== $rolActual) {
        throw new \InvalidArgumentException('No puede modificar su propio rol...');
    }

    $modeloRoles = new ModeloRoles();
    if ($modeloRoles->esSuperadmin($rolActual) && $nuevoRol !== $rolActual) {
        throw new \InvalidArgumentException('El rol de un Superadmin no se puede modificar.');
    }
}
```

El mismo patrón aparece en `editarUsuario()` (`setIdRol` en línea 357) y `editarAdministrador()` (`setIdRol` en línea 579). El router solo exige el permiso de módulo `Usuarios`/`guardar` o `editar`, que un Administrador puede tener.

**Por qué es alto:** un Administrador puede crear una cuenta con rol Superadmin (o promover una cuenta aliada) y saltarse las protecciones que impiden modificar o eliminar al Superadmin. Rompe la segregación de funciones.

**Recomendación (reutilizando lo existente):**

- En `registrarAdmin()`, `editarUsuario()` y `editarAdministrador()`, validar el rol destino con `ModeloRoles::esSuperadmin()` y con el rol del actor.
- Solo un Superadmin puede asignar el rol Superadmin; un Administrador solo puede asignar roles de menor privilegio.
- Reutilizar `usuariosValidarCambioRol()` ampliándolo con la regla de asignación; no crear un flujo nuevo.
- Registrar en bitácora el rol anterior y el nuevo.

**Criterio de aceptación:** una petición de Administrador con el id del rol Superadmin debe responder 403/409; una de Superadmin debe funcionar.

---

### SEC-05 — La invalidación de sesión web no corta la ejecución y el bloqueo no borra el token

| Campo | Valor |
|---|---|
| Severidad | **Alto** |
| Estado | Abierto (preexistente) |
| CWE | CWE-384 (Session Fixation), CWE-613 (Insufficient Session Expiration) |
| OWASP Top 10 | A01:2021 Broken Access Control, A07:2021 Identification and Authentication Failures |
| ISO 27001 | A.5.15, A.5.16, A.8.5 |

**Evidencia**

Cuando el token de sesión no coincide, el router redirige pero **no detiene la ejecución**:

```php
// src/config/Rutas.php:206-208
if (noigual($us["token"], $_SESSION["token_de_session"])) {
    header("location: /");
}
```

Además, la comparación usa `==` (comparación laxa) a través de `noigual()`. Y la lista negra no invalida el token de sesión:

```php
// src/modelos/ModeloUsuarios.php:174-177
$data = ['estado' => 'BLOQUED'];
$sql = 'UPDATE usuario SET estado = :estado WHERE id_usuario = :id';
```

`buscar_por_id()` tampoco filtra por `estado`:

```php
// src/modelos/ModeloUsuarios.php:25
// ... WHERE u.id_usuario=:id
```

**Por qué es alto:** una sesión vieja, robada o de un usuario bloqueado puede seguir ejecutando el controlador aunque el token haya cambiado. El redirect sin `exit` hace que la comprobación sea cosmética. La lista negra no cierra sesiones web activas.

**Recomendación (reutilizando lo existente):**

- Añadir `exit;` después del `header("location: /")`.
- Comparar tokens con `hash_equals()` y tipado estricto.
- Filtrar `u.estado = 'ACT'` en `buscar_por_id()` o en el router.
- En `userBlackList()`, limpiar/rotar `token_session` para forzar el cierre de sesiones activas.
- Reutilizar `session_regenerate_id(true)` que ya se usa en el login.

**Criterio de aceptación:** con token de sesión inválido, la respuesta debe ser una redirección y el controlador no debe ejecutarse; un usuario bloqueado debe perder la sesión web en la siguiente petición.

---

### SEC-06 — Credenciales y claves en el repositorio

| Campo | Valor |
|---|---|
| Severidad | **Alto** |
| Estado | Abierto (preexistente) |
| CWE | CWE-798 (Use of Hard-coded Credentials), CWE-540 (Information Exposure Through Source Code) |
| OWASP Top 10 | A02:2021 Cryptographic Failures, A05:2021 Security Misconfiguration |
| ISO 27001 | A.8.24, A.8.31, A.8.33 |

**Evidencia**

Hay dos archivos de pruebas versionados con credenciales:

- `tests/caja_negra/user_config.php`, líneas 12-14: URL, usuario y claves de API de TestLink.
- `tests/caja_negra/comun.php`, línea 36: usuario y contraseña por defecto para las pruebas Selenium.

Ambos aparecen en `git ls-files`, por lo que están en el repositorio y en su historial. No se reproducen los valores en este documento.

**Por qué es alto:** si las claves o la cuenta siguen vigentes, cualquier persona con acceso al repositorio puede usarlas. Aunque el entorno sea de pruebas, la reutilización de credenciales entre entornos es un riesgo frecuente. Además, borrar el archivo en un commit nuevo no elimina el secreto del historial.

**Recomendación:**

- Revocar y rotar las claves de TestLink y la contraseña de la cuenta de pruebas.
- Sacar los archivos del control de versiones y limpiar el historial con una herramienta tipo `git filter-repo` o BFG, coordinando con el equipo.
- Mover los valores a `.env` o a un gestor de secretos; dejar placeholders en el repositorio.
- Añadir un escáner de secretos en CI (por ejemplo, `gitleaks` o `trufflehog`) y una regla de revisión.
- Confirmar que `.env` y `src/config/keys/private.key` siguen ignorados (hoy lo están).

**Criterio de aceptación:** `git grep` no debe encontrar secretos; las claves antiguas deben estar revocadas; CI debe bloquear nuevos commits con secretos.

---

### SEC-07 — Rutas exentas y funciones auxiliares expuestas

| Campo | Valor |
|---|---|
| Severidad | **Medio** |
| Estado | Abierto (preexistente) |
| CWE | CWE-306 (Missing Authentication for Critical Function), CWE-749 (Exposed Dangerous Method or Function) |
| OWASP Top 10 | A01:2021 Broken Access Control |
| ISO 27001 | A.8.2, A.8.3, A.8.26 |

**Evidencia**

El router exceptúa varios controladores de la validación de permisos:

```php
// src/config/Rutas.php:108-111
if (in_array($this->controlador, ["ControllerIniciarSesion", "ControllerRecuperarContr"])) {
    call_user_func($metodo, $parametro ?? []);
    return;
}

// src/config/Rutas.php:210-213
if ($this->controlador == "ControllerInicio" || $this->controlador == "ControllerPerfil" || ...) {
    call_user_func($metodo, $parametro ?? []);
    return;
}
```

Dentro de esos controladores, algunas acciones no verifican sesión ni permiso:

```php
// src/controllers/ControllerInicio.php:296-301
function mostrarHorario($datos)
{
    $modelo = new ModeloCita();
    $modelo->setIdDoctor(unhashId($datos[0]));
    echo json_encode($modelo->mostrarHorarioDoctores());
}
```

```php
// src/controllers/ControllerInicio.php:167-171
function servicios()
{
    $modeloInicio = new ModeloInicio();
    echo json_encode($modeloInicio->servicios());
}
```

Además, el router despacha cualquier función existente en el archivo del controlador. Una función auxiliar sin argumentos, como `iniciarServidorWebSocket()`, queda accesible por URL:

```php
// src/controllers/ControllerIniciarSesion.php:196
function iniciarServidorWebSocket(): void
{
    // ...
}
```

**Por qué es medio:** `mostrarHorario` expone horarios de doctores sin autenticación; `servicios` expone el catálogo; `iniciarServidorWebSocket` puede lanzar un proceso en segundo plano y ser usado para agotar recursos si el servidor no arranca. No se encontró exposición directa de datos de pacientes por esta vía, pero la superficie de rutas es inconsistente y difícil de auditar.

**Recomendación (reutilizando lo existente):**

- Añadir a `mostrarHorario()` y `servicios()` la misma guarda que ya usan `citas()`, `citasDeHoy()` o `retornarDoctores()`: `exigirPermisoInicio('Citas')` / `exigirPermisoInicio('Estadisticas')` según corresponda.
- Sustituir el despacho por `function_exists()` por una lista explícita de métodos públicos permitidos por controlador (allowlist).
- Mover las funciones auxiliares (`websocket*`, `iniciarServidorWebSocket`, `generarCodigo`) a clases de servicio o marcarlas como privadas; el router no debe poder invocarlas.
- En `perfilAjax()`, devolver 401 si no hay sesión, en lugar de dejar que el modelo falle.

**Criterio de aceptación:** una petición sin sesión a `/Inicio/mostrarHorario/...` debe responder 401/403; las funciones auxiliares no deben ser rutas.

---

### SEC-08 — Rate limit basado en una cabecera falsificable y sin bloqueo por cuenta

| Campo | Valor |
|---|---|
| Severidad | **Medio** |
| Estado | Abierto (preexistente) |
| CWE | CWE-307 (Improper Restriction of Excessive Authentication Attempts), CWE-290 (Authentication Bypass by Spoofing) |
| OWASP Top 10 | A07:2021 Identification and Authentication Failures |
| ISO 27001 | A.8.5, A.8.16 |

**Evidencia**

El router toma la IP de `X-Forwarded-For` sin validar si el proxy es de confianza:

```php
// src/config/Rutas.php:50-53
$ip = $_SERVER['REMOTE_ADDR'];
if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
}
```

Los límites son 60 peticiones cada 10 segundos por IP y 20 por segundo por sesión:

```php
// src/config/RateLimiter.php:10-12
private $limite_ip = 60;
private $ventana_tiempo_IP = 10;
private $limite_user = 20;
```

El login no incrementa intentos fallidos por cuenta y el login móvil tampoco los registra:

```php
// src/controllers/ControllerIniciarSesion.php:342
$modelo->setIntentosFallidos(0); // solo en éxito
```

**Por qué es medio:** un atacante puede rotar `X-Forwarded-For` para evadir el límite por IP y probar contraseñas sin bloqueo por cuenta. El límite de 60/10 s es permisivo para fuerza bruta sostenida. El riesgo aumenta si el sistema está expuesto a Internet.

**Recomendación (reutilizando lo existente):**

- Usar `REMOTE_ADDR` y confiar en `X-Forwarded-For` solo si la petición viene de un proxy allowlisted.
- Implementar bloqueo/backoff por cuenta reutilizando los campos `intentos_fallidos` que ya existen en `ModeloInicioSesion` (hoy no se incrementan).
- Unificar el comportamiento web y móvil.
- Añadir alerta/bitácora cuando se supere un umbral de fallos.

**Criterio de aceptación:** N intentos fallidos sobre el mismo usuario deben producir bloqueo o backoff, independientemente de la IP o de la cabecera.

---

### SEC-09 — Errores internos devueltos al cliente

| Campo | Valor |
|---|---|
| Severidad | **Medio** |
| Estado | Abierto (preexistente) |
| CWE | CWE-209 (Generation of Error Message Containing Sensitive Information) |
| OWASP Top 10 | A09:2021 Security Logging and Monitoring Failures |
| ISO 27001 | A.8.15, A.8.28 |

**Evidencia**

Varios endpoints móviles devuelven `$e->getMessage()` al cliente:

```php
// src/controllers/ControllerCitas.php:664 y 707
"error" => "Error interno en el servidor: " . $e->getMessage()

// src/controllers/ControllerHospitalizacion.php:746
echo json_encode(Cifrado::cifrarRespuesta(["ok" => false, "error" => $e->getMessage()]));
```

También ocurre en `ControllerPerfil` y `ControllerRecuperarContr` en sus bloques `catch`.

**Por qué es medio:** los mensajes pueden revelar nombres de tablas, columnas, rutas o detalles de SQL. Aunque `Cifrado` ofusca la respuesta, el cliente legítimo (o alguien que conozca la clave pública) puede leerla. Facilita la explotación de otros hallazgos.

**Recomendación (reutilizando lo existente):**

- Devolver un mensaje genérico (“No se pudo procesar la solicitud”) y registrar el detalle con `error_log` y un identificador de correlación.
- Reutilizar el patrón de `facturaResponderError()` que ya centraliza el JSON de error.
- No incluir trazas ni mensajes de PDO en la respuesta.

**Criterio de aceptación:** ante un fallo simulado de base de datos, la respuesta no debe contener el mensaje interno; el log sí debe tenerlo.

---

### SEC-10 — `listaNegraAjax` no aplica la guarda de rol

| Campo | Valor |
|---|---|
| Severidad | **Medio** |
| Estado | Abierto (expuesto por `986cf79b`: se guardó la vista y las acciones, pero no el listado AJAX) |
| CWE | CWE-862 (Missing Authorization) |
| OWASP Top 10 | A01:2021 Broken Access Control |
| ISO 27001 | A.5.15, A.5.18, A.8.3 |

**Evidencia**

La vista y las acciones de alta/baja tienen la guarda:

```php
// src/controllers/ControllerUsuarios.php:108-116
function listaNegra()
{
    if (!usuariosPuedeGestionarBlacklist()) {
        header('location: /Inicio/inicio/permiso');
        exit;
    }
    // ...
}
```

Pero el listado AJAX no:

```php
// src/controllers/ControllerUsuarios.php:119-124
function listaNegraAjax()
{
    if (empty($_GET)) {
        http_response_code(409);
        // ...
    }
    // consulta y devuelve usuarios bloqueados
}
```

El router solo exige el módulo `Usuarios` con permiso `consultar` (`equivalencias.php:164`), que puede tener un rol distinto de Administrador/Superadmin.

**Por qué es medio:** un rol con acceso de consulta a Usuarios puede enumerar la lista negra (cédula, nombre, teléfono, correo, usuario) aunque no pueda modificarla. Es una fuga de datos personales y una inconsistencia con la regla de negocio.

**Recomendación:** añadir al inicio de `listaNegraAjax()` la misma llamada `usuariosPuedeGestionarBlacklist()` y responder 403. No hace falta crear un endpoint nuevo.

**Criterio de aceptación:** un rol no autorizado recibe 403 al consultar `/Usuarios/listaNegraAjax`.

---

### SEC-11 — Endurecimiento HTTP pendiente: CSP, HSTS y CORS

| Campo | Valor |
|---|---|
| Severidad | **Medio** |
| Estado | Parcial (hay cabeceras, pero con debilidades) |
| CWE | CWE-1021 (Improper Restriction of Rendered UI Layers), CWE-319 (Cleartext Transmission) |
| OWASP Top 10 | A05:2021 Security Misconfiguration |
| ISO 27001 | A.8.20, A.8.23, A.8.26 |

**Evidencia**

`.htaccess` ya define `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` y una CSP; pero la CSP permite scripts inline:

```apache
# .htaccess:46
Header set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://www.google.com https://www.gstatic.com; ..."
```

No se observa `Strict-Transport-Security` ni una redirección explícita a HTTPS. Varios endpoints móviles declaran CORS abierto:

```php
// src/controllers/ControllerCitas.php:638 y 678
header("Access-Control-Allow-Origin: *");

// src/controllers/ControllerHospitalizacion.php:707
header("Access-Control-Allow-Origin: *");
```

**Por qué es medio:** `'unsafe-inline'` reduce la protección de la CSP frente a XSS. Sin HSTS, un usuario podría ser degradado a HTTP en la primera visita. `Access-Control-Allow-Origin: *` es aceptable para una app nativa que no usa cookies, pero es riesgoso si algún endpoint se consume desde un navegador.

**Recomendación:**

- Migrar la CSP a nonces/hashes y eliminar `'unsafe-inline'` de `script-src`; mantener `'unsafe-inline'` en estilos solo si es imprescindible y documentarlo.
- Añadir `Strict-Transport-Security` cuando HTTPS esté verificado en producción.
- Restringir CORS a orígenes conocidos o eliminarlo en endpoints de app nativa; añadir `Vary: Origin`.
- Mantener las cabeceras actuales; no se propone un componente nuevo.

**Criterio de aceptación:** CSP sin `'unsafe-inline'` en scripts (o excepción documentada); HSTS presente; CORS con allowlist.

---

### SEC-12 — `innerHTML` con datos de base de datos (defensa en profundidad)

| Campo | Valor |
|---|---|
| Severidad | **Bajo** |
| Estado | Abierto (hardening) |
| CWE | CWE-79 (Improper Neutralization of Input During Web Page Generation) |
| OWASP Top 10 | A03:2021 Injection |
| ISO 27001 | A.8.28 |

**Evidencia**

`f.js` construye filas con `innerHTML` e interpola nombres y descripciones:

```js
// src/assets/js/f.js:1317 y 1367
if (tabla) tabla.innerHTML = html;
// ...
${element.servicio} / ${element.doctor} / ${element.nombre} / ${element.medida}
```

Hoy el riesgo está mitigado porque los modelos validan nombres de personas, insumos, roles y categorías con expresiones restrictivas (`ValidacionNombre`, `ModeloInsumo::setNombre`, etc.). Pero la defensa depende de que esa validación se mantenga en todos los caminos.

**Recomendación:** usar `textContent` o creación de nodos para los valores dinámicos, o un helper de escape reutilizable en `src/assets/js/generic/`. No cambiar el flujo de facturación; solo la forma de pintar.

**Criterio de aceptación:** un nombre con `<` o `"` se muestra literalmente y no se interpreta como HTML.

---

### SEC-13 — Login y logout sin CSRF

| Campo | Valor |
|---|---|
| Severidad | **Bajo** |
| Estado | Abierto (preexistente) |
| CWE | CWE-352 (Cross-Site Request Forgery) |
| OWASP Top 10 | A01:2021 Broken Access Control |
| ISO 27001 | A.8.5, A.8.26 |

**Evidencia**

`ControllerIniciarSesion` está exento del router y el login no valida un token CSRF; `cerrarSession()` tampoco:

```php
// src/config/Rutas.php:108-111
if (in_array($this->controlador, ["ControllerIniciarSesion", "ControllerRecuperarContr"])) {
    call_user_func($metodo, $parametro ?? []);
    return;
}
```

```php
// src/controllers/ControllerInicio.php:185
function cerrarSession()
{
    // ...
    session_destroy();
}
```

La cookie `SameSite=Strict` reduce el riesgo de CSRF cross-site, pero no protege ante XSS same-site ni ante navegadores/extensiones que no la respeten.

**Recomendación:** añadir el `csrf_token` que ya se genera en el login (`ControllerIniciarSesion.php:370`) al formulario de inicio de sesión y validarlo; hacer el logout por POST con CSRF. Reutilizar el patrón existente.

**Criterio de aceptación:** un POST de login sin token válido se rechaza; el logout solo funciona por POST autenticado.

---

### SEC-14 — Trazabilidad de commits y reloj del entorno

| Campo | Valor |
|---|---|
| Severidad | **Bajo** |
| Estado | Abierto (proceso) |
| CWE | No aplica (hallazgo de auditoría) |
| OWASP Top 10 | A09:2021 Security Logging and Monitoring Failures |
| ISO 27001 | A.8.15, A.8.17, A.8.32 |

**Evidencia**

- `233679f2` está fechado `2026-12-06`, mientras el HEAD es `17d16174` (2026-12-02) y la revisión es 2026-12-03.
- Algunos mensajes son informales (“Confien, se estabilizó”, “cambios practicamente puro visual”), lo que dificulta reconstruir el cambio.
- La migración de producción se aplicó manualmente, sin un registro de migraciones.

**Por qué es bajo:** no es una vulnerabilidad explotable, pero debilita la auditoría y la gestión de cambios. Un desfase de reloj puede afectar logs, tokens y orden de eventos.

**Recomendación:** sincronizar el reloj (NTP), adoptar una convención de mensajes (`tipo(ámbito): descripción`), firmar/taggear releases y registrar cada migración aplicada. No requiere cambios de código de negocio.

---

## 4. Mejoras y correcciones verificadas en los commits

### 4.1. Mejoras de seguridad

| Mejora | Commit | Evidencia | Valor |
|---|---|---|---|
| Consulta de perfil con columnas explícitas en lugar de `SELECT *` | `6e173aa7` | `ModeloPerfil.php:127` | Evita exponer `password`, `token_session` y otros campos internos. Aplica minimización de datos. |
| Autorización móvil por rol/módulo | `233679f2` | `Rutas.php:250-333`, `ControllerPermisos.php:209-247`, `ModeloPermisos.php:mapaPermisos()` | Cierra el acceso móvil a módulos no permitidos y responde 403 cifrado. |
| Citas móviles limitadas al doctor autenticado | `233679f2` | `ModeloCita.php:244-295`, `ModeloHospitalizacion.php:85-100` | Evita que un doctor vea la agenda y el resumen de otros doctores. |
| Guardas de rol y protección del Superadmin | `70d3f16d` | `ControllerUsuarios.php:17-47`, `ModeloRoles.php:320-360` | Impide autodegradarse, borrar el propio usuario, borrar/modificar al Superadmin y eliminar roles con usuarios. |
| Lista negra restringida a Administrador/Admin/Superadmin | `986cf79b` | `ModeloRoles.php:puedeGestionarBlacklist()`, `ControllerUsuarios.php:97-116,196-200,270-274` | Alinea la funcionalidad con la regla de negocio y evita que otros roles la usen; se valida por nombre de rol, no por id fijo. |
| Menú de lista negra condicionado al rol y oculto para el resto | `986cf79b` | `head.php:20-24,358-359` | Reduce exposición visual y refuerza la intención. |
| Eliminación del módulo Validaciones | `70d3f16d` | `ControllerValidaciones.php` eliminado, `head.php` sin enlace | Reduce superficie de ataque y código muerto. |
| Total de factura autoritativo del servidor | `119bb514` | `ModeloFactura.php:815-849` | El total se recalcula desde `detalle_factura`; se descarta el total del navegador. |
| Validación de precios y montos de pago | `119bb514` | `ModeloFactura.php:setPrecioServicio`, `setPrecioInsumo`, `setMontosPagos` | Evita precios negativos o montos inconsistentes. |
| Rate limit y cookies seguras | Previo | `Rutas.php:28-35`, `RateLimiter.php` | `HttpOnly`, `SameSite=Strict`, `Secure` cuando hay HTTPS; primera barrera contra abuso. |
| CSRF en acciones de escritura | Previo | Múltiples controladores (`hash_equals`) | Protección amplia en usuarios, citas, facturación, pacientes, insumos, etc. |
| Hash de contraseñas y verificación | Previo | `password_hash`, `password_verify` | No se almacenan contraseñas en claro. |
| Validación de imágenes | Previo | `ImagenUpload.php` | Verifica tamaño, MIME real, dimensiones y contenido; nombres aleatorios. |
| Errores de producción ocultos | Previo | `Rutas.php:348-353` | `display_errors=0` fuera de local. |

### 4.2. Correcciones funcionales y de calidad

| Corrección | Commit | Evidencia | Resultado |
|---|---|---|---|
| Edición de insumo por `name` y no por posición | `4c7a7674` | `insumo.js` | Si se agrega/reordena un campo, la edición sigue trayendo los datos correctos. |
| Manejo de errores y `null` en insumo | `4c7a7674` | `insumo.js` | Evita `undefined` y alerta al usuario si el insumo no carga. |
| Modales secuenciales sin solapamiento | `17d16174` | `f.js:1544+`, `modalAgregarFactura.php` | Evita backdrop huérfano y `body` bloqueado; corrige el solapamiento reportado. |
| Scroll interno del modal de confirmación | `17d16174` | `styleAdicional.css`, `modalAgregarFactura.php` | El body hace scroll y el footer queda visible. |
| Cards de altura uniforme y botones al pie | `4c7a7674` | `base.css`, `styleAdicional.css` | Consistencia visual en servicios e insumos. |
| Sidebar activa por subpágina | `70d3f16d` | `head.php` | Mejora orientación del usuario. |
| Chat solo flotante | `70d3f16d` | `head.php` | Evita duplicidad de accesos. |
| Scrollbars visibles y modo oscuro neutro | `70d3f16d` | `base.css` | Usabilidad y accesibilidad. |
| Perfil en navbar | `70d3f16d` | `head.php` | Agrupa perfil, ayuda y cierre de sesión. |
| Edición de insumo por nombre | `4c7a7674` | `insumo.js` | Menos acoplamiento al HTML. |
| Botón de cédula menor deshabilitado | `ae882685` | `modalAgregarPaciente.php`, `modalesCitas-Control.php` | Evita una generación no deseada. |
| Reportes mejorados | `3cc5c1a3` | `ControllerReportes.php`, `ModeloReporte.php`, vistas | Nueva capacidad de reporte global. |
| Responsive del chat | `feda21ec` | `chatModal.css` | Mejora en pantallas pequeñas. |

### 4.3. Correcciones pendientes o incompletas

| Punto | Evidencia | Riesgo | Acción |
|---|---|---|---|
| `personal_id_personal` `NOT NULL` en producción frente a `NULL` en la migración | `002_factura_integridad.sql` define `INT(11) NULL`; el VPS tenía `NOT NULL` | Error `1364` al facturar servicios sin doctor | Crear migración `004` idempotente con `MODIFY ... NULL` y registrarla. |
| `precio_unitario`, `subtotal` y `total` aún `FLOAT` en producción | La migración `002` define `DECIMAL(12,2)`; se reportó `FLOAT` en producción | Diferencias de redondeo en dinero | Verificar `information_schema.COLUMNS` y normalizar a `DECIMAL`. |
| Sin tabla de migraciones aplicadas | `database/migraciones/README.md` indica ejecución manual | Deriva de esquema y despliegues inconsistentes | Añadir `schema_migrations` y un comando/CI que valide el esquema. |
| `Warning: Undefined array key 1` en `Rutas.php:76` | `$metodo = $this->partes[1];` sin `??` | Ruido en logs; rutas incompletas | Validar segmentos y responder 404/400. |
| `facturaTokenCsrf()` repite la misma clave | `ControllerFactura.php:24` | Mantenimiento; no cambia el comportamiento | Corregir a una sola lectura (o `getallheaders`). |
| `cambiarCApk()` sin política de contraseña | `ControllerRecuperarContr.php:410` | Contraseñas débiles | Reutilizar la expresión de `cambiarC()`. |
| `listaNegraAjax()` sin guarda | `ControllerUsuarios.php:119` | Enumeración de bloqueados | Añadir `usuariosPuedeGestionarBlacklist()`. |
| `header("location: /")` sin `exit` | `Rutas.php:207` | La ejecución continúa | Añadir `exit`. |
| `INSERT INTO usuario VALUES (...)` sin columnas | `ModeloUsuarios.php:319` | Frágil ante cambios de esquema | Especificar columnas. |

**Corrección aplicada en el VPS (según la incidencia del 409):**

```sql
ALTER TABLE detalle_factura
    MODIFY COLUMN personal_id_personal INT(11) NULL DEFAULT NULL;
```

Esa sentencia resolvió el error `1364`, pero se ejecutó manualmente. Debe incorporarse a una migración `004` idempotente, probarse en un entorno de staging y no ejecutarse a ciegas en otras bases.

---

## 5. Alineación con normas y estándares

> **Nota:** la columna “Estado” es una evaluación de evidencia, no una declaración de certificación. “Parcial” significa que hay controles implementados pero faltan pruebas, documentación o cierre de brechas.

### 5.1. ISO/IEC 27001:2022 (Anexo A) e ISO/IEC 27002:2022

| Control | Evidencia en el sistema | Estado | Brecha / acción |
|---|---|---|---|
| A.5.15 Control de acceso | Permisos por módulo, guardas de rol, menú condicionado | Parcial | SEC-03, SEC-04, SEC-05, SEC-07, SEC-10 |
| A.5.16 Gestión de identidades | Usuarios, roles, JWT, sesión | Parcial | Revocación móvil y cierre de sesiones web |
| A.5.17 Información de autenticación | `password_hash`/`password_verify`, CSRF, tokens | Parcial | SEC-02, SEC-08, SEC-13 |
| A.5.18 Derechos de acceso | Roles Administrador/Superadmin, lista negra | Parcial | Asignación de Superadmin (SEC-04) |
| A.8.2 Derechos de acceso privilegiado | Guardas de Superadmin, bitácora | Parcial | Falta restringir la asignación del rol |
| A.8.3 Restricción de acceso a la información | Consulta de perfil acotada, roles por módulo | Parcial | SEC-10, SEC-07 |
| A.8.5 Autenticación segura | Hash de contraseñas, regeneración de sesión | Parcial | SEC-02, SEC-08 |
| A.8.8 Gestión de vulnerabilidades técnicas | Revisión estática, pruebas unitarias | Parcial | Falta SAST/DAST y `composer audit` |
| A.8.9 Gestión de la configuración | `.env`, `.htaccess`, migraciones | Parcial | Deriva de esquema, HSTS, registro de migraciones |
| A.8.12 Prevención de fuga de datos | Perfil sin `SELECT *`, IDs hasheados | Parcial | SEC-06, SEC-09 |
| A.8.15 Registro | Bitácora de login, usuarios, roles, facturación | Parcial | Fechas inconsistentes, errores sin correlación |
| A.8.16 Actividades de seguimiento | Rate limit, logs | Parcial | SEC-08, alertas |
| A.8.17 Sincronización de relojes | Fechas de commits y logs | No cumple | SEC-14; verificar NTP |
| A.8.20 Seguridad de redes | HTTPS, cookies `Secure`, CSP | Parcial | HSTS y CSP con `unsafe-inline` (SEC-11) |
| A.8.24 Uso de criptografía | `password_hash`, JWT HS256, AES/RSA | Parcial | SEC-02, SEC-06, gestión de claves |
| A.8.25 Ciclo de vida de desarrollo seguro | Revisiones, pruebas, commits | Parcial | Falta política formal y gates |
| A.8.26 Requisitos de seguridad de aplicaciones | CSRF, autorización, validación | Parcial | SEC-01, SEC-09, SEC-13 |
| A.8.28 Codificación segura | PDO preparado, validaciones, sanitización | Parcial | SEC-01, SEC-09, SEC-12 |
| A.8.31 Separación de entornos | `.env`, configuración local | No cumple | Credenciales de prueba versionadas (SEC-06) |
| A.8.32 Gestión de cambios | Commits, migraciones, documentación | Parcial | Migración manual, mensajes informales, fecha futura |
| A.8.33 Información de prueba | Datos de prueba en `tests/` | No cumple | Credenciales reales en archivos versionados (SEC-06) |
| A.8.34 Protección durante auditoría | Bitácora, revisión | Parcial | Falta retención y control de acceso a logs |

### 5.2. ISO/IEC 27799 (seguridad de la información en salud)

| Aspecto | Evidencia | Estado | Comentario |
|---|---|---|---|
| Confidencialidad de datos de pacientes | Roles, permisos, perfil acotado, IDs hasheados | Parcial | SEC-07 y SEC-10 pueden exponer datos internos; SEC-09 filtra detalles. |
| Integridad de información clínica y financiera | Total de factura en servidor, validaciones | Parcial | SEC-01 afecta integridad financiera. |
| Disponibilidad | Rate limit, manejo de errores | Parcial | SEC-07 (spawn de procesos) y SEC-08. |
| Trazabilidad | Bitácora de acciones críticas | Parcial | Fechas y correlación de logs. |
| Gestión de incidentes | No se observa procedimiento formal | No cumple | Documentar runbook y responsables. |

### 5.3. ISO/IEC 25010 (calidad de producto)

| Característica | Evaluación | Evidencia |
|---|---|---|
| Seguridad | Parcial | Hallazgos SEC-01 a SEC-11. |
| Fiabilidad | Parcial | Correcciones de totales y modales; faltan pruebas de integración. |
| Mantenibilidad | Parcial | Mejoras de legibilidad y guardas; aún hay `function_exists` y helpers expuestos. |
| Usabilidad | Buena | Correcciones visuales, modales, sidebar, modo oscuro. |
| Eficiencia | Parcial | Consultas por request en menú/perfil; no se midió. |

### 5.4. ISO/IEC/IEEE 29119-2 (pruebas)

| Práctica | Evidencia | Estado |
|---|---|---|
| Pruebas unitarias de cálculos | `factura_validacion_test.php` 35/35, `factura_calculo_test.php` 16/16, `conversion_factura_test.php` 15/15 | Cumple parcialmente |
| Pruebas de seguridad de controladores | `ControllerInicioSecurityTest.php` 3/3 | Cumple parcialmente (solo `retornarDoctores`) |
| Pruebas de integración | No disponibles localmente por MySQL | No cumple en este entorno |
| Pruebas de regresión visual | No automatizadas | No cumple |
| Pruebas móviles | No ejecutadas | No cumple en esta revisión |

### 5.5. OWASP Top 10:2021 y ASVS 4.0.3 (referencia de buenas prácticas)

| Riesgo OWASP | Hallazgos relacionados | Comentario |
|---|---|---|
| A01 Broken Access Control | SEC-03, SEC-04, SEC-05, SEC-07, SEC-10 | Es el grupo más numeroso. |
| A02 Cryptographic Failures | SEC-02, SEC-06 | Código en JWT y secretos en repo. |
| A03 Injection | Sin hallazgo crítico | Uso generalizado de PDO preparado; mantener. |
| A04 Insecure Design | SEC-01 | La tasa “autoritativa” depende del cliente. |
| A05 Security Misconfiguration | SEC-11 | CSP débil, sin HSTS, CORS abierto. |
| A06 Vulnerable Components | No evaluado | Ejecutar `composer audit`; versiones observadas: `firebase/php-jwt` 7.2.1, `phpmailer` 6.12.0. |
| A07 Authentication Failures | SEC-02, SEC-08 | Recuperación y fuerza bruta. |
| A08 Integrity Failures | SEC-01, deriva de esquema | Cambios manuales sin registro. |
| A09 Logging Failures | SEC-09, SEC-14 | Errores y trazabilidad. |
| A10 SSRF | No encontrado | No se identificó entrada de URL controlada por usuario en el servidor. |

**ASVS 4.0.3 — capítulos aplicables:** V2 (autenticación), V3 (sesión), V4 (control de acceso), V5 (validación), V7 (errores/logs), V9 (comunicación), V14 (configuración). Los hallazgos SEC-01 a SEC-11 afectan principalmente V2, V3, V4 y V14.

---

## 6. Plan de acción priorizado

> **Regla de trabajo:** no paralelizar cambios que toquen los mismos archivos. `Rutas.php`, `ModeloFactura.php`, `ControllerInicio.php`, `ControllerUsuarios.php`, `ModeloUsuarios.php` y `f.js` son puntos de conflicto.

### 6.1. Inmediato (0–72 horas)

| Prioridad | Acción | Hallazgo | Responsable sugerido | Criterio de aceptación |
|---|---|---|---|---|
| P0 | Revisar y corregir la fuente de la tasa de cambio; el servidor no debe aceptar la tasa de sesión como oficial | SEC-01 | Backend + Frontend | Factura con tasa manipulada se rechaza o se recalcula con tasa oficial. |
| P0 | Sacar el código del JWT de recuperación; guardar hash/estado en servidor | SEC-02 | Backend | El `resetToken` no revela el código; un solo uso; política de contraseña. |
| P0 | Revocar/rotar claves y credenciales de `tests/caja_negra`; limpiar historial | SEC-06 | DevOps + Seguridad | Claves antiguas inválidas; `git grep` sin secretos. |
| P1 | Restringir la asignación del rol Superadmin | SEC-04 | Backend | Administrador recibe 403/409 al intentar asignar Superadmin. |
| P1 | Añadir `exit` y comparación estricta; limpiar token al bloquear | SEC-05 | Backend | Token inválido no ejecuta el controlador; bloqueado pierde sesión. |

### 6.2. Corto plazo (1–2 semanas)

| Prioridad | Acción | Hallazgo | Responsable sugerido | Criterio de aceptación |
|---|---|---|---|---|
| P1 | Revalidar estado/rol en cada petición móvil; invalidar tokens | SEC-03 | Backend | Bloqueado recibe 401; rol nuevo aplica en la siguiente petición. |
| P1 | Guardas en `mostrarHorario`, `servicios` y allowlist de rutas | SEC-07 | Backend | Rutas sin sesión responden 401/403; helpers no son rutas. |
| P2 | Rate limit por cuenta y IP confiable | SEC-08 | Backend + DevOps | Bloqueo tras N fallos, sin depender de `X-Forwarded-For`. |
| P2 | Mensajes de error genéricos + log correlacionado | SEC-09 | Backend | Respuesta sin detalles internos; log con ID. |
| P2 | Guarda en `listaNegraAjax` | SEC-10 | Backend | Rol no autorizado recibe 403. |
| P2 | Endurecer CSP/HSTS/CORS | SEC-11 | DevOps + Frontend | CSP sin `unsafe-inline` en scripts; HSTS; CORS con allowlist. |

### 6.3. Mediano plazo (2–6 semanas)

| Prioridad | Acción | Hallazgo | Responsable sugerido | Criterio de aceptación |
|---|---|---|---|---|
| P3 | Migración `004` idempotente para `personal_id_personal NULL` y tipos `DECIMAL` | Deriva de esquema | DBA + Backend | Esquema de producción coincide con migraciones; `1364` no reaparece. |
| P3 | Tabla `schema_migrations` y verificación en CI | Deriva de esquema | DevOps | Cada despliegue valida migraciones aplicadas. |
| P3 | Escapar HTML en `f.js` o usar `textContent` | SEC-12 | Frontend | Nombres con `<` se muestran literales. |
| P3 | CSRF en login/logout | SEC-13 | Backend | Login sin token rechazado; logout por POST. |
| P3 | SAST/DAST, `composer audit`, escaneo de secretos | A.8.8 / A.8.31 | DevOps | Pipeline con gates de seguridad. |
| P3 | Pruebas de integración y de regresión de los flujos corregidos | ISO 29119-2 | QA | Suite reproducible en CI con MySQL. |
| P3 | Documentar procedimiento de incidentes y retención de logs | ISO 27799 / A.8.15 | Seguridad | Runbook aprobado. |

### 6.4. Orden sugerido para no romper la facturación

1. SEC-06 (secretos) y SEC-05 (sesión): no tocan la lógica de negocio.
2. SEC-02 (recuperación): aislado del flujo de facturación.
3. SEC-01 (tasa): toca `ControllerInicio`, `tasaCambio`, `ModeloFactura` y `coversion.js`; hacerlo en un solo lote y con pruebas de cálculo.
4. SEC-04 (roles): toca `ControllerUsuarios` y `ModeloRoles`; hacerlo después de las pruebas de roles.
5. SEC-03/SEC-07/SEC-08/SEC-09/SEC-10/SEC-11: lotes separados por archivo.
6. Migración `004` y esquema: antes de cualquier despliegue que dependa de las columnas nuevas.

---

## 7. Evidencia de verificación

### 7.1. Estado del repositorio

- Rama: `trayect-4`.
- HEAD: `17d16174`.
- `git status --short`: sin cambios pendientes al momento de la revisión.
- `git diff --check`: sin errores de whitespace.
- `php -l` sobre `Rutas.php`, `ControllerUsuarios.php`, `ControllerInicio.php`, `ControllerRecuperarContr.php`, `ControllerCitas.php`, `ModeloFactura.php`, `ModeloUsuarios.php`, `ModeloRoles.php`: sin errores de sintaxis (solo el warning de entorno por `openssl` ya cargado).

### 7.2. Pruebas ejecutadas

| Prueba | Resultado |
|---|---|
| `tests/ControllerInicioSecurityTest.php` | 3/3, 7 aserciones |
| `tests/conversion_factura_test.php` | 15/15, 0 fallos |
| `tests/factura_validacion_test.php` | 35/35, 0 fallos |
| `tests/factura_calculo_test.php` | 16/16, 0 fallos |

**Interpretación:** las pruebas confirman cálculos, validaciones y algunas guardas de controladores. **No** cubren los hallazgos SEC-01 a SEC-11; por eso se requieren pruebas nuevas ligadas a cada corrección.

### 7.3. Comandos útiles para reproducir la revisión (no destructivos)

```powershell
git log -12 --date=short --pretty=format:'%h|%ad|%an|%s'
git show 17d16174
git show 233679f2 -- src/config/Rutas.php src/controllers/ControllerPermisos.php
rg -n "valorDolar|tasaCambioActual|guardarTasaManual" src
rg -n "resetToken|codigo" src/controllers/ControllerRecuperarContr.php
rg -n "setIdRol\(unhashId|usuariosValidarCambioRol" src/controllers/ControllerUsuarios.php
rg -n "header\(\"location: /\"\)|noigual" src/config/Rutas.php
rg -n "X-Forwarded-For" src
git grep -l "TESTLINK_API_KEY" -- tests
```

> No ejecutar `git grep` con el valor de los secretos en la salida; usar `-l` para listar solo archivos.

### 7.4. Lo que no se pudo verificar

- Conexión a MySQL local: `Connection refused`.
- Comportamiento real de la app móvil y del correo de recuperación.
- Funcionamiento de la CSP/HSTS en el servidor de producción.
- Estado exacto del esquema de producción más allá de lo reportado en la incidencia del 409.
- Compatibilidad de las migraciones `002`/`003` con una base que ya las tenía aplicadas parcialmente.

---

## 8. Anexo: checklist de cierre

### 8.1. Seguridad

- [ ] SEC-01: la tasa oficial no se puede fijar desde el cliente.
- [ ] SEC-02: el código de recuperación no viaja en el token.
- [ ] SEC-03: el bloqueo/rol se refleja en la siguiente petición móvil.
- [ ] SEC-04: solo Superadmin asigna Superadmin.
- [ ] SEC-05: token inválido no ejecuta el controlador; bloqueo cierra sesión.
- [ ] SEC-06: secretos revocados y fuera del historial.
- [ ] SEC-07: rutas auxiliares no expuestas; `mostrarHorario`/`servicios` con guarda.
- [ ] SEC-08: rate limit por cuenta e IP confiable.
- [ ] SEC-09: errores genéricos al cliente.
- [ ] SEC-10: `listaNegraAjax` con guarda.
- [ ] SEC-11: CSP/HSTS/CORS endurecidos.
- [ ] SEC-12: `innerHTML` escapado.
- [ ] SEC-13: CSRF en login/logout.
- [ ] SEC-14: fechas y mensajes de commit consistentes.

### 8.2. Esquema y despliegue

- [ ] Migración `004` aplicada y registrada.
- [ ] `personal_id_personal` nullable en producción.
- [ ] `precio_unitario`, `subtotal`, `total` y `monto` en `DECIMAL`.
- [ ] Tabla `schema_migrations` y verificación en CI.
- [ ] Respaldo previo a cualquier cambio de esquema.

### 8.3. Documentación

- [ ] Este documento revisado y firmado por el responsable técnico.
- [ ] Hallazgos críticos/altos con ticket y responsable.
- [ ] Evidencia de pruebas adjunta al cierre de cada ticket.
- [ ] Runbook de incidentes y contactos actualizado.

---

## 9. Conclusión

Los commits recientes consolidan una mejora real: hay más guardas, menos exposición de datos en el perfil, autorización móvil y un total de facturación calculado en el servidor. Eso es valioso y debe conservarse.

Pero el sistema todavía tiene dos brechas que no permiten considerarlo seguro para producción: la tasa de cambio confiada al cliente y el código de recuperación móvil dentro del JWT. A ellas se suman la falta de revocación efectiva de sesiones/tokens, la posibilidad de que un Administrador se convierta en Superadmin y secretos versionados. Ninguna de estas brechas requiere reescribir el sistema: se corrigen reutilizando los componentes y flujos que ya existen (permisos por módulo, `tasaCambioActual`, `$_SESSION['recuperacion']`, `token_session`, `usuariosPuedeGestionarBlacklist`, bitácora y migraciones).

La recomendación es cerrar primero los P0, agregar pruebas de regresión para cada corrección y no desplegar cambios de esquema sin migración versionada. Con esas acciones, el sistema queda en una posición razonable para una evaluación ISO formal, pero este documento por sí solo no certifica cumplimiento.
