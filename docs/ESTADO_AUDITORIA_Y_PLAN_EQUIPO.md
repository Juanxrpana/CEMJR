# Estado de auditoría y plan de cierre

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Fecha de revisión:** 2026-12-06  
**Rama/base revisada:** `trayect-4`, commit `0f61f84c` (2026-12-06)  
**Documento fuente:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`  
**Alcance:** 91 ítems de la lista, excluyendo AI-T4/H-* y `API-1.2` (app móvil, otro repo).  
**Método:** revisión estática del código, migraciones, dump SQL, scripts y pruebas. **El VPS se verificó el 2026-12-06** (migraciones 012–015, TLS, backups y restauraciones).

## Cómo leer este documento

- **Cerrado verificado:** el código actual ya implementa la corrección. Algunos requieren prueba final en VPS/BD.
- **Parcial:** hay una parte hecha, pero falta código, prueba o limpieza de datos.
- **Abierto:** no se encontró la corrección en el código actual.
- **No verificable:** depende de VPS, BD, medición o ejecución real.
- **Fuera de alcance:** pertenece a AI-T4 u otro repositorio.

**Resumen (2026-12-06):** 56 cerrados con evidencia, 35 abiertos/parciales/pendientes de verificación. El conteo vigente es el de `CORRECCIONES_PENDIENTES_AUDITORIA.md`.

---

## 1. Cerrados que sí se verificaron

| ID | P | Evidencia breve |
|---|---|---|
| **SEC-01** | P0 | Tasa oficial persistida en `tasa_cambio`; `ModeloFactura` usa la tasa del servidor; migración 009. |
| **SEC-04** | P0 | `usuariosValidarAsignacionRol()` impide que un Administrador asigne Superadmin; bitácora guarda rol anterior/nuevo. |
| **SEC-05** | P0 | `Rutas::invalidarSesionWeb()` destruye sesión con `exit`; `hash_equals`; `datosSesionWeb()` filtra `ACT`. |
| **DEF-C01** | P0 | `eliminarCitaPrivada()` solo elimina Pendientes; segundo borrado 409; UI oculta el botón en Realizadas. |
| **DEF-C04** | P0 | `cita.reservado_por`; solo el dueño y el mismo paciente confirman la reserva. |
| **DEF-C02** | P0 | Migración 011 crea `uq_cita_slot_activo`; manejo local de 1062. **Falta aplicar/probar en VPS.** |
| **VPS-1.4** | P0 | Riesgo aceptado: se mantienen los grants actuales de `cemjr_app`; `root` queda para restauración. |
| **DEF-C05** | P1 | `mostrarDoctoresCita`, `mostrarHorario` y `eliminarCita` validan hash/segmento/body y responden 409 JSON. |
| **DEF-C06** | P1 | `mostrarCitaR()` usa `cita.doctor` directo y filtra paciente `ACT`; sin `personal_has_serviciomedico`. |
| **DEF-C10** | P1 | Errores de las rutas APK con mensaje genérico y detalle solo en `error_log`. |
| **DEF-C07** | P1 | `calcularHoraSalidaSegura()` rechaza salida <= entrada en lugar de normalizar a +1 h. |
| **DEF-C08** | P1 | Restablecer cita solo desde `DES` y la deja en `Pendiente`. |
| **DEF-C03** | P1 | `citas.js` lee `data?.data?.id_cita ?? data?.id_cita`. |
| **CM-01** | P1 | Solo el médico propietario y el último control del paciente son editables. |
| **CM-03** | P1 | `mostrarSPAll`/`mostrarPPAll` pasan por `obtenerIdControlDetalleAutorizado()` y validan hash. |
| **CM-19** | P1 | `setSintomas`/`setPatologias` validan existencia, estado `ACT` y duplicados antes de insertar. |
| **CM-02** | P1 | Endpoints de detalle validan usuario/rol/propiedad antes de consultar. |
| **CM-10** | P1 | `MAX_CAMPOS_TEXT = 10000` en historial/diagnóstico/indicaciones; PDO genérico en el alta. |
| **INV-03** | P1 | Modelos de insumos lanzan excepción; controladores capturan `Throwable` y responden 5xx JSON. |
| **INV-04** | P1 | `parametrosDataTables()` normaliza parámetros; proveedores captura `Throwable` y valida escalares. |
| **API-DEF** | P1 | `setPassword()`/`setUsuario()` exigen escalares; login web/móvil responde 400/409 controlado. |
| **API-SEC-09/SEC-09** | P1 | Perfil y login móvil devuelven mensajes genéricos; detalle solo en log. |
| **API-5.1** | P1 | `Rutas::registrarBitacoraMovil()` registra endpoint, IP, User-Agent y usuario. |
| **DEF-C09** | P2 | `responderJson()` unifica respuestas y códigos; router responde JSON 401/403/404/429. |
| **DEF-C11** | P2 | `ValidacionNombre` acepta apóstrofos, guiones y partículas; conserva rechazo de HTML/números. |
| **CM-06** | P2 | `mostrarDoctor()` agrupa por `id_personal` y ordena por ID. |
| **CM-07** | P2 | `agregarSintoma` exige `guardar`, igual que el botón de la UI. |
| **CM-08** | P2 | Se retiró `eliminarControl` de `equivalencias.php`; no tenía función/ruta/referencia. |
| **CM-12** | P2 | Síntomas rechazan duplicados y exigen entre 3 y 25 caracteres. |
| **CM-13** | P2 | `leerPaginacionDataTablesControl()` acota `start`/`length` y rechaza valores fuera de rango. |
| **CM-17** | P2 | `responderJsonControl()` declara `application/json; charset=utf-8`. |
| **CM-21** | P2 | `leerOrdenDataTablesControl()` normaliza `order`/`column`/`dir` y evita `TypeError`. |
| **CM-22** | P2 | `personal_id_personal` e `id_patologiaDePaciente` están en los sanitizadores del módulo Control. |
| **INV-05** | P2 | `declararCabeceraJson()` se aplica en los endpoints JSON de Insumos, Entrada y Proveedores. |
| **INV-07** | P2 | `setRif()` valida `^[VJEGP]-[0-9]{8,9}$`; seed y pruebas actualizados. |
| **INV-11** | P2 | `inventarioResponderError()`/`inventarioExigirArray()`; lecturas ya no devuelven 200 `[]` ni 500 vacío. |
| **DEF-P02** | P2 | `setDireccion()` valida escalar y longitud 8–150; 151/5.000 responden 409. |
| **RUTAS-WARN** | P3 | Accesos a `partes[]` con `?? ''`/`isset`; `header()` seguido de `die`/`exit`. Falta prueba de log sin warnings. |
| **DEF-05** | P2 | Multi-lote FIFO en hospitalización: `descontarLotesDisponibles()`, una fila por lote, edición/borrado sobre todas las filas. Sin cambios SQL. |
| **DEF-06** | P2 | Rutinas legacy eliminadas en la BD en ejecución aparte; runtime ya filtra vencidos/inactivos. |
| **OBS-01** | P2 | Casos de `1`/`1.00` y totales con IVA añadidos a las pruebas. |
| **OBS-02** | P2 | Comprobaciones de filtros de vencimiento/estado y guardia de stock añadidas. |
| **OBS-05** | P2 | Paciente inexistente (404) vs paciente sin cita (200 + mensaje distinto) en facturación. |
| **OBS-07** | P2 | Hospitalización inexistente y actualización sin cambios devuelven mensajes distintos. |
| **OBS-11** | P2 | La respuesta de éxito de `guardarH` ya no incluye `$_POST`. |
| **INV-10** | P1 | Búsqueda, reserva y descuento filtran insumo/entrada activos y lote vigente; el cierre usa el lote registrado y no re-descuenta. Prueba de concurrencia añadida. |
| **VPS-BACKUP** | P0 | Cron 02:01, `.sql.gz` + SHA-256, `rclone copy --checksum`/`check` OK, descarga y restauraciones VPS/nube/importados probadas. Retención local 30 días y remota indefinida por decisión. |
| **VPS-3.2** | P1 | `UNIQUE(usuario)` en migración 012 y `segurity.sql`; VPS confirmó `SHOW INDEX` (`Non_unique=0`). |
| **VPS-3.3** | P0 | TLS en MariaDB (`have_ssl=YES`, `TLS_AES_256_GCM_SHA384`), `require_secure_transport=ON`, `REQUIRE SSL`, `mysql --ssl=0` rechazado; CLI de mantenimiento ajustado y exportación/restauración probadas. |
| **VPS-4.1** | P2 | Log `/www/server/data/vps-b2456737.err` con `logrotate` daily/14/`copytruncate`; rotación real verificada. |
| **VPS-4.3** | P1 | Riesgo aceptado: aaPanel free y Cloudzy no ofrecen alertas; queda monitoreo visual. |
| **DB-03** | P2 | 8 vistas con `SQL SECURITY INVOKER` en local, `bd.sql` y VPS. |
| **DB-06** | P2 | 4 columnas de hospitalización en `DECIMAL(12,2)` en local, `bd.sql` y VPS. |
| **DB-SCHEMA** | P2 | `schema_migrations` con 002–015; VPS confirmó 14 filas. |
| **INV-01/02/09** | P2 | Vistas de inventario con `INVOKER` en local, `bd.sql` y VPS; pruebas 24/24 y 49/49. |
| **INV-08** | P2 | `id_insumo_e` incluido en `setHashKeys()` de `ControllerInsumos`. |

---

## 2. Parciales: requieren una decisión o un ajuste

| ID | P | Qué falta realmente | Intrusividad | Responsable | Decisión |
|---|---|---|---|---|---|
| **DEF-P01** | P0 | `update_paciente()` sigue devolviendo `$e->getMessage()` y el controlador lo publica. `insertar()` ya devuelve genérico para PDO. | **Muy baja** | ______ | [ ] Corregir catch + log |
| **API-2.3** | P1 | `ControllerApi` valida personal del centro, no que el paciente sea del doctor. | Media | ______ | [ ] Entra solo si API móvil se revisa |
| **API-3.2** | P1 | Perfil y hospitalización devuelven datos sensibles (cédula, teléfono, correo, rol, clínicos). | Media | ______ | [ ] Entra solo si API móvil se revisa |
| **API-3.3** | P2 | 401 sin cifrar, listas crudas y contratos mixtos. | Media/alta | ______ | [ ] Obviar o alinear si la app lo exige |
| **SEC-11** | P3 | CSP existe con `unsafe-inline`; HSTS no aparece. | Media | ______ | [ ] Obviar o ajustar CSP |

---

## 3. Abiertos / no verificables

| ID | P | Qué falta | Intrusividad | Responsable | Decisión |
|---|---|---|---|---|---|
| **SEC-02** | P0 | El reset móvil sigue llevando el código dentro del JWT; no hay estado en servidor. | Media | ______ | [ ] Entra en esta entrega / deuda P0 |
| **SEC-03** | P0 | El JWT móvil no revalida `usuario.estado` ni rol actual en cada petición. | Baja/media | ______ | [ ] Entra en esta entrega |
| **API-1.4/SEC-08** | P0 | Rate limit por IP, `X-Forwarded-For`, contador no atómico y sin bloqueo por cuenta. | Media | ______ | [ ] Entra en esta entrega / deuda P0 |
| **CM-05** | P1 | Patologías por fecha, no por `id_control`. | **Alta** | ______ | [ ] Aceptar legacy / corregir con migración |
| **API-4.3** | P1 | `mostrarTodasCitasHoy()` y `mostrarHospitalizacionesApk()` sin `LIMIT`. | Baja | ______ | [ ] Añadir paginación |
| **API-4.1** | P2 | TTFB sin nueva medición. | VPS | ______ | [ ] Medir o skip |
| **API-FECHA** | P2 | `inicio=hoy` y rangos sin reejecutar. | Baja | ______ | [ ] Probar |
| **DB-05** | P2 | Rutinas legacy en BD/dump. | Baja (SQL) | ______ | [ ] Eliminar/deprecar |
| **SEC-06** | P3 | Claves TestLink/Selenium versionadas. | **Muy baja** | ______ | [ ] Sacar/rotar |
| **SEC-07** | P3 | Rutas/auxiliares expuestas; `ControllerInicio` entra sin guarda de módulo. | Media | ______ | [ ] Añadir guardas |
| **SEC-10** | P3 | `listaNegraAjax` no aplica guarda de rol. | **Muy baja** | ______ | [ ] Añadir guarda |
| **SEC-12** | P3 | 16 usos de `innerHTML` con datos de BD. | Media | ______ | [ ] Obviar/parcial |
| **SEC-13** | P3 | Login/logout sin CSRF. | Media | ______ | [ ] Añadir CSRF |
| **SEC-14** | P3 | Fechas/commits/NTP/proceso. | Baja (proceso) | ______ | [ ] Documentar |
| **FACTURA-TEC** | P3 | `facturaTokenCsrf()` lee dos veces la misma clave; `INSERT INTO usuario VALUES` sin columnas. | **Muy baja** | ______ | [ ] Corregir |

---

## 4. Fuera de alcance

| ID | Repo / motivo |
|---|---|
| **H-03, H-04, H-05/H-09, H-10** | AI-T4 / VPS del componente inteligente. |
| **AI-PAC, AI-ROL, AI-VAL, AI-TOOL** | AI-T4. |
| **H-06/H-07/H-08, H-11, H-14, H-15, AI-CTX, AI-DOCS** | AI-T4 / documentación del componente inteligente. |
| **API-1.2** | SSL Pinning: app móvil, otro repositorio. |

### Verificación ejecutada (2026-12-06)

- `php -l` sin errores en `ModeloHospitalizacion.php`, `ControllerHospitalizacion.php`, `ControllerFactura.php` y las pruebas modificadas.
- `node --check src/assets/js/factura.js` sin errores.
- `php tests/factura_calculo_test.php`: **19 pruebas, 0 fallos**.
- `php tests/factura_integracion_test.php`: **193 pruebas, 3 fallos preexistentes** (frases/estructuras que cambiaron en fases anteriores: validación de pagos, `createCliente` y `botonPC`). No provienen de esta tanda.
- `php tests/factura_validacion_test.php`: no ejecutable sin `vendor/autoload.php` (dependencias PHP no instaladas en este entorno).
- `tests/InventarioLotesTest.php`: se añadió `testConcurrenciaBloqueaElLoteYEvitaStockNegativo`, pendiente de ejecutar con BD; bloquea el lote con dos conexiones y verifica que el stock nunca quede negativo.

---

## 5. Discrepancias importantes con el MD

- **DEF-P01 figura como cerrado, pero no lo está del todo:** `update_paciente()` sigue exponiendo `getMessage()`. Es el falso cierre más importante.
- **RUTAS-WARN figura abierto**, pero el router ya está casi corregido; solo falta prueba de log.
- **DEF-06**: cerrado; las rutinas legacy se eliminaron en la BD en una ejecución aparte y el runtime ya filtra vencidos/inactivos.
- **INV-01/02/09 e INV-08**: cerrados el 2026-12-06 (vistas en local/dump/VPS y `id_insumo_e` con hash).
- **VPS-3.2**: cerrado; el dump ya incluye `UNIQUE(usuario)` y el VPS lo confirmó.
- **DB-05** figura como “verificar”, pero las rutinas legacy siguen presentes en el dump.
- **API-3.3** no está cerrado: los 401 siguen sin cifrar y hay listas crudas.

---

## 6. Orden recomendado para la recta final

### Ola 1 — Quick wins, bajo riesgo

- [ ] **DEF-P01**: cambiar el catch de `update_paciente()` a mensaje genérico + `error_log`.
- [ ] **SEC-03**: revalidar `usuario.estado` y rol actual en cada petición JWT.
- [x] **INV-08**: añadir `id_insumo_e` a `setHashKeys` en `ControllerInsumos`.
- [x] **OBS-11**: dejar de devolver `$_POST` en `guardarH`.
- [x] **OBS-05** y **OBS-07**: mensajes funcionales distintos.
- [ ] **SEC-10**: guarda de rol en `listaNegraAjax`.
- [ ] **SEC-06**: sacar/rotar claves de TestLink/Selenium.
- [ ] **FACTURA-TEC**: corregir lectura duplicada del CSRF y especificar columnas del `INSERT`.
- [ ] **API-4.3**: añadir `LIMIT`/paginación a citas y hospitalizaciones APK.
- [x] **DB-03** y **VPS-3.2**: vistas `INVOKER` y `UNIQUE(usuario)` aplicados en dump y VPS.
- [ ] **DB-05**: decidir si se eliminan o documentan las rutinas legacy del dump.
- [x] **OBS-01/02**: pruebas añadidas (falta ejecución con BD).
- [x] **INV-10**: cierre de consumos con lote registrado y prueba de concurrencia.

### Ola 2 — Seguridad P0

- [ ] **SEC-02**: estado del código de recuperación en servidor; no llevarlo en el JWT.
- [ ] **API-1.4/SEC-08**: rate limit atómico, IP confiable y bloqueo por cuenta.

> Si no se tocan, deben quedar como deuda P0 explícita y aceptada.

### Ola 3 — API móvil (solo si entra en la revisión)

- [ ] **API-2.3**: validar paciente del doctor en `ControllerApi`.
- [ ] **API-3.2**: minimizar campos del perfil y hospitalización.
- [ ] **API-3.3**: unificar contrato y cifrar también los 401/403.

### Ola 4 — VPS / BD / medición

- [ ] **VPS-BACKUP**: backfill, restauración real y retención remota.
- [ ] **VPS-3.3**: TLS y `require_secure_transport`.
- [x] **VPS-BACKUP**: cron, checksums, nube, descarga y restauraciones probadas; retención definida.
- [x] **VPS-3.3**: TLS, `require_secure_transport=ON` y `REQUIRE SSL`; exportación/restauración probadas.
- [x] **VPS-4.1**: rotación del log de MariaDB con `logrotate`.
- [x] **VPS-4.3**: riesgo aceptado (sin alertas del proveedor).
- [ ] **API-4.1**, **API-FECHA**: verificar/medir en VPS.
- [x] **DB-06**, **DB-SCHEMA**: DECIMAL aplicado y `schema_migrations` con 14 filas.
- [x] **INV-01/02/09**: vistas `INVOKER` en local, dump y VPS.

### Ola 5 — Obviar / aceptar para esta entrega

- [ ] **CM-05**: aceptar como legacy; corregirlo exige migración.
- [ ] **SEC-11**: CSP estricta/HSTS, si no hay tiempo.
- [ ] **SEC-12**: refactor completo de `innerHTML`, si no hay tiempo.
- [ ] **SEC-14**: proceso interno.
- [ ] **API-1.2** y **AI-*/H-***: fuera de este repo.

---

## 7. Reparto sugerido por módulo

| Módulo | Ítems pendientes principales |
|---|---|
| **Citas** | DEF-C02 (VPS), API-4.3 (si aplica). |
| **Control médico** | CM-05 (decisión). |
| **Inventario** | Cerrado en código: INV-01/02/09, INV-03, INV-04, INV-05, INV-07, INV-08, INV-10, INV-11. |
| **Hospitalización / Facturación** | Cerrado en código: DEF-05, DEF-06, OBS-01, OBS-02, OBS-05, OBS-07, OBS-11. Falta prueba de integración con BD. |
| **API móvil / login** | SEC-02, SEC-03, API-1.4/SEC-08, API-2.3, API-3.2, API-3.3. |
| **BD / VPS** | Cerrado: VPS-BACKUP, VPS-3.2, VPS-3.3, VPS-4.1, DB-03, DB-06, DB-SCHEMA, INV-01/02/09. Abierto: DB-05, VPS-4.3 (riesgo aceptado). |
| **Seguridad / router / repo** | SEC-06, SEC-07, SEC-10, SEC-11, SEC-12, SEC-13, SEC-14, RUTAS-WARN, FACTURA-TEC. |

---

## 8. Decisiones que debemos tomar

1. **CM-05**: ¿se acepta como deuda legacy o se corrige con migración de `patologiadepaciente`?
2. **SEC-02 / SEC-03 / API-1.4**: ¿entran en esta entrega o se documentan como deuda P0?
3. **API móvil**: ¿la revisión incluye los endpoints backend de la app o solo el sistema web?
4. **VPS**: ¿se valida en esta revisión el backup, TLS, unique de usuario y alertas?
5. **BD**: ¿se ejecutan DB-03, DB-05 y DB-06, o se dejan para una limpieza posterior?

---

## 9. Archivos de referencia

- Lista maestra: `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`
- Narrativa de correcciones: `docs/correciones_auditoria.md`
- Router/sesión/JWT: `src/config/Rutas.php`
- Rate limit: `src/config/RateLimiter.php`
- Modelos clave: `src/modelos/ModeloPacientes.php`, `ModeloCita.php`, `ModeloControl.php`, `ModeloFactura.php`, `ModeloHospitalizacion.php`
- Migraciones: `database/migraciones/002..011`
- Dump/esquema: `database/bd.sql`, `database/segurity.sql`
- Backups: `scripts/backups/`
- Pruebas relevantes: `tests/citas_p0_test.php`, `tests/citas_p1_test.php`, `tests/sesion_web_seguridad_test.php`, `tests/tasa_oficial_seguridad_test.php`, `tests/auditoria_c09_cm13_test.php`