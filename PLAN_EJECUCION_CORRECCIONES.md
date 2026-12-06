# Plan de ejecución — cierre de hallazgos CEMJR / MIDI

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Componente inteligente:** AI-T4 / MIDI  
**Rama:** `trayect-4`  
**Commit base revisado:** `7463fd64` (“Corrige validaciones y flujos de facturación y hospitalización”)  
**Fecha:** 2026-12-05  
**Uso:** documento de trabajo para repartir tareas entre el equipo. Cada fila debe cerrarse con código, prueba y evidencia.

---

## 1. Resumen ejecutivo

### 1.1. Qué se verificó

- `ITEM.docx` (instrumentos de auditoría de BD, API móvil, pacientes, doctores, facturación, citas, control médico e inventario).
- `Correcciones hechas.md` y el commit `7463fd64`.
- Documentación CEMJR: `correcciones-para-defensa-final.md`, `AUDITORIA_SEGURIDAD_ULTIMOS_COMMITS.md`, `EGM.md`, `EGM_DRIFT_REPORT.md`, `LOTE_E_INVENTARIO.md`.
- Documentación AI-T4: `EGM.md`, `2026-12-03_DRIFT_REPORT.md`, `docs/08-auditoria-mantenimiento.md`, `docs/10-operacion-vps-dominios-sqlite.md`, `SEGURIDAD_PROMPT.md`, `docs/06/07`.

### 1.2. Resultado de las pruebas al momento de este plan

| Prueba | Resultado actual |
|---|---|
| `tests/factura_validacion_test.php` | **37 pruebas, 1 fallo** (cédula de 6 dígitos) |
| `tests/correcciones_validacion_test.php` | **Falla** en “cédula válida de seis dígitos” |
| `tests/conversion_factura_test.php` | 15/15 |
| `tests/factura_calculo_test.php` | 16/16 |
| `tests/tasa_cambio_test.php` | 48 pruebas, 1 fallo (revisar si es preexistente) |

**Conclusión:** el commit del compañero corrige varios defectos reales de hospitalización/facturación, pero **deja la suite en rojo** por la regla de cédula 6–8. No se puede declarar cerrado ese punto hasta poner verde la suite.

### 1.3. Decisiones tomadas

| Código | Decisión | Alcance |
|---|---|---|
| **DEC-01** | La cédula de facturación se acepta de **6 a 8 dígitos**, con sufijo `-R` para menores. | Búsqueda y facturación. Si se decide aplicar también a pacientes/citas/control, replicar en sus setters. |
| **DEC-02** | Alinear el teléfono del **alta de paciente desde Citas** con la regla `telefonoPaciente`. | `vistasCitas/modalesCitas-Control.php` y regla genérica si aplica. |

### 1.4. Qué ya está cerrado y no debe reabrirse

- **CM-09** — tildes y signos clínicos en control médico.
- **DEF-P03** — teléfono 212 en backend y modales principales de paciente.
- **DEF-03 de facturación** — cantidad `3.9` rechazada.
- **DEF-09 de facturación** — anulación por GET sin CSRF.
- **CORS 1.3 de API móvil** — `Access-Control-Allow-Origin: *` eliminado.
- **Anulación de factura** — doble anulación rechazada y stock repuesto.
- **Total de factura** — recalculado en servidor.
- **Zona horaria/hora pasada en citas** — `America/Caracas` y rechazo de horas vencidas.
- **Aviso de cita duplicada mismo día** — endpoint y JS.
- **Hospitalización/facturación de la última tanda** — CSRF hospitalario, doctores inactivos, montos decimales, límite de 2 camillas, duplicados, devolución al lote de origen y verificación de `rowCount`.

---

## 2. Reglas de trabajo

1. **Lote por lote.** No paralelizar dos cambios que toquen el mismo archivo.
2. **Cada ítem se cierra con evidencia:** commit, archivos, prueba ejecutada y resultado.
3. **Nada de pruebas de integración contra la base real.** Usar base aislada/staging.
4. **Cambios de esquema:** siempre con respaldo verificado, migración idempotente y registro en `schema_migrations`.
5. **VPS:** no desplegar hasta tener evidencia en staging y aprobación.
6. **Definición de Done (DoD):**
   - código aplicado;
   - prueba automática o guion manual reproducible;
   - sin errores 500 vacíos ni fugas de `getMessage()`;
   - evidencia adjunta en la fila;
   - estado actualizado en este documento.

### 2.1. Plantilla de evidencia para cerrar una fila

```text
ID:
Commit / PR:
Archivos:
Prueba ejecutada:
Resultado:
Evidencia (log, captura, JSON, SQL):
Riesgo residual:
Responsable:
Fecha:
```

---

## 3. Fases de ejecución

| Fase | Objetivo | Ítems | Depende de | Criterio de salida |
|---|---|---|---|---|
| **0** | Decisiones y fugas críticas | DEC-01, DEC-02, DEF-P01 | — | Suite de cédula verde; teléfono alineado; paciente no filtra SQLSTATE |
| **1** | Citas | DEF-C01, C02, C03, C04, C05, C06, C07, C08, C09, C10, C11 | Fase 0 | Citas sin doble reserva, sin borrado de realizadas, sin 500 vacíos y listados conciliados |
| **2** | Control médico | CM-01…CM-22 (excepto CM-09) | Fase 1 | Alcance por médico, sin fugas SQL, detalle de patologías correcto |
| **3** | Inventario | INV-01…INV-11 (excepto cerrados) | Fase 2 | Papelera/listados coherentes; sin 500; stock y vencimientos consistentes |
| **4** | API móvil y seguridad | API-1.2, 1.4, 2.3, 3.2, 3.3, 4.1, 4.3, 5.1, DEF password, SEC-09 | Fase 1 | Rate limit efectivo; sin sobreexposición; contrato JSON único |
| **5** | VPS e infraestructura | VPS-1.4, 2.x, 3.2, 3.3, 4.1, 4.3, schema | Fase 0 | Usuario de BD mínimo, backups/restauración probados, TLS de BD |
| **6** | Componente inteligente | H-03…H-15, AI-TOOL, AI-ROL, AI-PAC, AI-VAL, AI-CTX | Fase 4 | Identidad firmada, auditoría por rol, backups MIDI y UI de validación resuelta |

> **Orden recomendado:** 0 → 1 → 2 → 3 → 4 → 5 → 6.  
> Si hay que paralelizar, hacerlo solo entre módulos que no comparten archivos.

---

## 4. Backlog — Decisiones pendientes

| ID | Prio | Estado | Acción requerida | Verificación / evidencia | Responsable sugerido |
|---|---|---|---|---|---|
| **DEC-01** | P0 | **POR APLICAR** | Cambiar `ModeloFactura::setCedula()` a `[1-9][0-9]{5,7}(-R[0-9]{1,2})?`; cambiar las dos regex de `f.js`; conservar `factura.php` en 6–8; actualizar pruebas. | `php tests/factura_validacion_test.php` y `php tests/correcciones_validacion_test.php` deben quedar verdes. Probar 5 (rechaza), 6, 7, 8 (acepta) y 9 (rechaza). Buscar un paciente real de 6 dígitos y facturarlo. | Backend + Frontend |
| **DEC-02** | P1 | **POR APLICAR** | En `vistasCitas/modalesCitas-Control.php:372` añadir `data-regla="telefonoPaciente"`, `type="tel"` e `inputmode="numeric"`. Opcional: quitar `212` de la regla genérica `telefono`. | Alta de paciente desde Citas: `0212...` debe bloquearse en UI y backend; `0412...` debe aceptar. | Frontend |

---

## 5. Backlog — Pacientes

| ID | Prio | Estado | Acción requerida | Verificación / evidencia | Responsable sugerido |
|---|---|---|---|---|---|
| **DEF-P01** | P0 | **FALTA** | `ModeloPacientes::insertar()` devuelve `$e->getMessage()` y el controlador lo publica. Cambiar a mensaje genérico y registrar detalle en `error_log`. | POST a `/Pacientes/guardar` con `direccion` de 70.000 caracteres: 409 genérico, sin `SQLSTATE`, sin columna ni traza; detalle en log. | Backend |
| **DEF-P02** | P1 | **PARCIAL** | La UI limita a 150, pero `setDireccion()` no tiene máximo y la columna es `TEXT`. Definir máximo (recomendado 150) y validarlo en backend. | 150 caracteres acepta; 151 y 5.000 rechazan 409; no truncar ni guardar distinto. | Backend |
| **DEF-P03** | — | **CERRADO** | Backend y modales principales ya rechazan 212. Solo queda DEC-02. | `04123454327` acepta; `02121234567` y `02411234567` rechazan. | — |

---

## 6. Backlog — Citas

| ID | Prio | Estado | Acción requerida | Verificación / evidencia | Responsable sugerido |
|---|---|---|---|---|---|
| **DEF-C01** | P0 | **FALTA** | `eliminarCitaPrivada()` debe validar estado; no borrar `Realizadas`; ocultar botón en esa pestaña. | POST sobre cita `Realizadas`: 409 y sin cambio. Segundo borrado: 409. La UI no muestra el botón. | Backend + Frontend |
| **DEF-C02** | P0 | **FALTA** | Agregar `UNIQUE(doctor, fecha, hora)` y bloquear la reserva (`FOR UPDATE` o transacción). | Dos sesiones distintas reservan el mismo cupo: solo una gana; la otra recibe 409. | DBA + Backend |
| **DEF-C03** | P1 | **FALTA** | `citas.js:1036` debe leer `data.data.id_cita` (o el contrato real). | Reservar, cambiar de opinión: la reserva anterior pasa a `Expirado` y el cupo se libera. | Frontend |
| **DEF-C04** | P0 | **FALTA** | El `UPDATE` de confirmación debe validar dueño de la reserva y paciente, no solo doctor/fecha/hora. | B intenta confirmar la reserva de A: se rechaza. Solo el dueño confirma. | Backend |
| **DEF-C05** | P1 | **FALTA/PARCIAL** | Envolver `unhashId()` en `try` en doctores, horario y borrado sin body; responder 409/400 JSON. | Hash `abc`, segmento ausente y POST sin body: nunca 500 vacío. | Backend |
| **DEF-C06** | P1 | **FALTA** | Revisar `mostrarCitaR()`: `INNER JOIN personal_has_serviciomedico` oculta historial si el doctor cambió de servicio; filtrar paciente `ACT` de forma coherente. | `SELECT COUNT(*) FROM cita WHERE estado='Realizadas'` debe coincidir con `recordsTotal` de la API. | Backend |
| **DEF-C07** | P1 | **FALTA** | `calcularHoraSalidaSegura()` debe rechazar rango invertido, no normalizarlo a +1 h. | `1:00 PM a 12:00 PM` → 409; no guardar 13:00–14:00. | Backend |
| **DEF-C08** | P1 | **FALTA** | “Restablecer” debe dejar `Pendiente`, no `ACT`. | Restaurar cita cancelada: aparece en listados y puede editarse. | Backend |
| **DEF-C09** | P2 | **FALTA** | Unificar contrato `{ok, data, error}` y códigos HTTP; eliminar `false` con 200 y 500 vacío. | Probar éxito, validación, inexistente y error: mismo sobre JSON. | Backend + Frontend |
| **DEF-C10** | P1 | **FALTA** | Quitar `getMessage()` de `ControllerCitas.php:662,704`; log interno. | Forzar error de BD: respuesta genérica; detalle solo en log. | Backend |
| **DEF-C11** | P2 | **FALTA** | Ampliar `ValidacionNombre` para apóstrofos, guiones y partículas reales. | `O'Brien`, `María-José`, `De la Rosa` aceptan; `<script>` y números rechazan. | Backend |

---

## 7. Backlog — Control médico

| ID | Prio | Estado | Acción requerida | Verificación / evidencia | Responsable sugerido |
|---|---|---|---|---|---|
| **CM-01** | P0 | **FALTA** | `editarControlDB()` debe validar que el control sea el último del paciente y del médico que edita. | Médico A intenta editar por POST el control de B: 403/409. La UI no es la única barrera. | Backend |
| **CM-02** | P1 | **FALTA** | `mostrarSPAll`/`mostrarPPAll` deben validar propietario, rol y pertenencia. | A pide el `id_control` de B: 403/409, sin datos. | Backend |
| **CM-03** | P1 | **FALTA** | Capturar hash inválido/segmento ausente en `mostrarSPAll`/`mostrarPPAll`/`mostrarSP`. | Hash inválido: 409/404 JSON, no 500 vacío. | Backend |
| **CM-05** | P1 | **HECHO** | `mostrarPatologiaP()` une por `id_control`; migración `016_patologia_por_control.sql` agrega la relación. | Paciente con dos controles el mismo día: cada control muestra solo sus patologías. | Backend |
| **CM-06** | P2 | **FALTA** | `mostrarDoctor()` no debe agrupar solo por `p.nombre`; usar ID y columnas agregadas. | Dos doctores homónimos aparecen ambos con IDs distintos. | Backend |
| **CM-07** | P2 | **VERIFICAR** | `agregarSintoma` está mapeado a `editar`, pero el botón se pinta con `guardar`. Alinear equivalencia y UI. | Rol con `guardar` sin `editar`: UI y endpoint deben coincidir. | Backend + Frontend |
| **CM-08** | P2 | **FALTA** | `eliminarControl` figura en `equivalencias.php` pero no existe en `ControllerControl`. Crear función o retirar equivalencia. | Llamar `/Control/eliminarControl`: existe o desaparece de equivalencias. | Backend |
| **CM-10** | P1 | **FALTA** | Definir máximo de campos TEXT y no publicar `getMessage()` en el 409. | Texto mayor al límite: 409 genérico; detalle en log. | Backend |
| **CM-12** | P2 | **FALTA** | `ModeloSintomas` debe comprobar duplicados y alinear mínimo (2 vs 3). | Duplicado rechazado; 2 caracteres rechazados si la regla es mínimo 3. | Backend |
| **CM-13** | P2 | **FALTA** | Acotar `length` y `start` de DataTables. | `length=100000` y `start` negativo: 4xx o valor acotado. | Backend |
| **CM-17** | P2 | **FALTA** | `ControllerControl` debe declarar `Content-Type: application/json; charset=utf-8`. | Cabecera correcta en éxito y 403. | Backend |
| **CM-19** | P1 | **FALTA** | Validar existencia, estado `ACT` y duplicados de síntomas/patologías antes de insertar. | ID inexistente/inactivo: 409 funcional, sin SQL crudo ni relaciones parciales. | Backend |
| **CM-20** | P2 | **FALTA** | Evitar reinsertar patologías premarcadas; agregar clave única o deduplicar. | Guardar dos veces el mismo control: no duplica relaciones. | Backend + Frontend |
| **CM-21** | P2 | **FALTA** | `strtoupper()` debe validar que el parámetro sea string. | `order[0][dir][]=ASC`: 4xx, no 500. | Backend |
| **CM-22** | P2 | **FALTA** | Hashear `personal_id_personal` y `id_patologiaDePaciente` en respuestas. | JSON sin IDs internos en claro. | Backend |

> **CM-09 está cerrado.** No reabrir salvo regresión.

---

## 8. Backlog — Inventario

| ID | Prio | Estado | Acción requerida | Verificación / evidencia | Responsable sugerido |
|---|---|---|---|---|---|
| **INV-01** | P1 | **FALTA** | `view_detalle_entradas` exige insumo `ACT` y vencimiento futuro; la papelera no puede restaurar entradas desactivadas con lote vencido o insumo inactivo. | Desactivar entrada con lote vencido/insumo inactivo: aparece en papelera y se restaura. | DBA + Backend |
| **INV-02** | P1 | **FALTA** | El listado de Entradas filtra `ACT` sobre una vista que excluye vencidos; históricos `REC` no aparecen. | `SELECT COUNT(*) FROM entrada` vs `recordsTotal`; nuevo alta visible; histórico consultable. | Backend |
| **INV-03** | P1 | **FALTA** | `insumosAjax()` responde 200 `[]` ante fallo; conteos dejan escapar excepción. | Simular fallo de BD: 5xx JSON controlado, no 200 vacío ni 500 sin cuerpo. | Backend |
| **INV-04** | P1 | **FALTA** | Proveedores solo captura `InvalidArgumentException`; `strtoupper()` sin comprobar tipo. | `nombre[]=X` y `order[0][dir][]=ASC`: 4xx, no 500. | Backend |
| **INV-05** | P2 | **FALTA** | Controladores de inventario deben declarar `application/json`. | Cabecera correcta en éxito y error. | Backend |
| **INV-07** | P1 | **FALTA** | `ModeloProveedores::setRif()` debe validar formato en backend, no solo en el navegador. | POST directo con RIF `abc`: 409; duplicado sigue bloqueado. | Backend |
| **INV-08** | P2 | **FALTA** | Agregar `id_insumo_e` a `setHashKeys` en entradas y papelera. | JSON con ID hasheado, sin numérico en claro. | Backend |
| **INV-09** | P1 | **FALTA** | `view_resumen_insumos` parte de `entrada_insumo` con `INNER JOIN`; un insumo sin lotes elegibles desaparece. | Insumo activo con lotes vencidos/agotados: aparece con stock 0 y permite editar/desactivar. | DBA + Backend |
| **INV-10** | P1 | **PARCIAL/VERIFICAR** | El módulo de hospitalización ya filtra vencidos/inactivos, pero `DescontarLotes` fue revertido y no hay prueba extremo a extremo. | Probar lote vigente, vencido, inactivo, sin stock y concurrencia; verificar que el lote registrado sea el descontado. | Backend + QA |
| **INV-11** | P2 | **FALTA** | Unificar contrato de error; eliminar 200 `false`, 200 `[]` y 500 vacío. | Misma estructura y códigos en validación, CSRF, hash, inexistente y error de BD. | Backend |

---

## 9. Backlog — API móvil y seguridad

| ID | Prio | Estado | Acción requerida | Verificación / evidencia | Responsable sugerido |
|---|---|---|---|---|---|
| **API-1.2** | P1 | **FALTA** | Implementar SSL Pinning en la app móvil. | Probar con proxy MITM: la app debe rechazar el certificado. | Móvil |
| **API-1.4** | P0 | **FALTA** | Usar `REMOTE_ADDR` o proxy allowlisted; contador atómico; bloqueo/backoff por cuenta. | Rotar `X-Forwarded-For`: no evade. 65 concurrentes: no pasan todas. N fallos por usuario: bloqueo. | Backend + Infra |
| **API-2.3** | P1 | **PARCIAL/VERIFICAR** | Citas/hospitalización ya filtran por doctor; `ControllerApi` no filtra por paciente y FastAPI confía en headers sin firma. | Doctor no accede a controles/patologías de paciente ajeno; `X-Usuario-Id` firmado o validado servidor a servidor. | Backend + IA |
| **API-3.2** | P1 | **PARCIAL** | Perfil ya no usa `SELECT *`, pero sigue devolviendo cédula, teléfono, correo y rol; hospitalización devuelve diagnóstico, historia, severidad, total e IDs. | Revisar campo por campo contra cada pantalla; enmascarar cédula/teléfono; separar detalle clínico. | Backend + Móvil |
| **API-3.3** | P2 | **FALTA** | Definir sobre único `{ok, data, error}` y cifrarlo siempre. | Login, Citas, Hospitalización, Inicio y 401/403 con el mismo contrato. | Backend |
| **API-4.1** | P2 | **VERIFICAR** | No hay nueva medición de TTFB. | Medir Citas, Hospitalización, Perfil, especialidades y login; adjuntar medianas y picos. | QA + Infra |
| **API-4.3** | P1 | **FALTA** | Agregar `LIMIT`/paginación a `mostrarTodasCitasHoy()` y `mostrarHospitalizacionesApk()`. | Probar con volumen alto; el dispositivo no recibe todo de golpe. | Backend |
| **API-5.1** | P1 | **FALTA** | Registrar usuario, IP, User-Agent y endpoint de cada llamada móvil. | Verificar filas en `segurity.bitacora` para Citas/Hospitalización/Perfil/Inicio. | Backend |
| **API-DEF** | P1 | **FALTA** | `setPassword()` debe validar que sea escalar; `password_verify()` no debe recibir arrays. | `password={}` en login móvil: 409/400 controlado, no 500 vacío. | Backend |
| **API-FECHA** | P2 | **VERIFICAR** | El arreglo de zona horaria puede haber corregido `inicio=hoy`; no se re-ejecutó. | Repetir `inicio=hoy`, parámetro suelto y rango invertido. | QA |
| **API-SEC-09** | P1 | **FALTA** | Quitar `getMessage()` de respuestas móviles; log correlacionado. | Forzar error de BD: respuesta genérica; log con ID. | Backend |

---

## 10. Backlog — VPS e infraestructura

| ID | Prio | Estado | Acción requerida | Verificación / evidencia | Responsable sugerido |
|---|---|---|---|---|---|
| **VPS-1.4** | P0 | **VERIFICAR** | Confirmar `cemjr_app` en el VPS y reducir grants; hoy la migración 004 da `CREATE`, `DROP`, `ALTER`, `EVENT`, `TRIGGER`. | `SELECT user,host FROM mysql.user`; `SHOW GRANTS`; la app conecta con `cemjr_app`; privilegios mínimos documentados. | DBA + Infra |
| **VPS-2.1/2.2/2.3/2.4** | P0 | **VERIFICAR/INFRA** | A6 está implementado en local sin commit; falta cron, copia externa, restauración y retención. | Ejecutar respaldo completo sin binlog; programar cron; copiar fuera del VPS; restaurar en staging; definir retención 30/90 días y conservar log. | Infra + Backend |
| **VPS-3.2** | P1 | **FALTA** | `segurity.usuario.usuario` sigue sin `UNIQUE`. | Migración con `UNIQUE(usuario)`; intento de duplicado rechazado. | DBA |
| **VPS-3.3** | P0 | **FALTA** | `Db.php:22,34` conecta sin SSL; falta `require_secure_transport`. | Configurar TLS y PDO con CA; conexión sin TLS debe fallar. | DBA + Infra |
| **VPS-4.1** | P2 | **PARCIAL** | Error log de MariaDB sin ruta/rotación/monitoreo documentado. | Definir ruta, rotación y revisión; documentar en runbook. | Infra |
| **VPS-4.3** | P1 | **FALTA** | Alertas de CPU/memoria no activas. | Activar umbrales y probar una notificación real. | Infra |
| **VPS-SCHEMA** | P1 | **FALTA** | `personal_id_personal NULL` manual; `DECIMAL` pendiente; no hay `schema_migrations`. | Migración 005 idempotente; `schema_migrations`; comparar `information_schema` VPS vs repo. | DBA |

---

## 11. Backlog — Componente inteligente AI-T4

| ID | Prio | Estado | Acción requerida | Verificación / evidencia | Responsable sugerido |
|---|---|---|---|---|---|
| **H-03** | P0 | **FALTA** | La cola de validación confía en `X-Usuario-Rol`; firmar identidad o validar servidor a servidor. | Petición con rol falso debe rechazarse. | IA + Backend |
| **H-04** | P1 | **FALTA** | `GET /auditoria` solo exige API key; exigir rol de auditor/superusuario. | API key sin rol: 403. | IA |
| **H-05/H-09** | P0 | **VERIFICAR/INFRA** | Backup MIDI no ejecutado a las 02:00; restauración no probada. | Ejecutar backup, revisar log, restaurar snapshot con `PRAGMA integrity_check` y `foreign_key_check`. | Infra |
| **H-06/H-07/H-08** | P2 | **FALTA** | `.env` sin GPG; checksums/GFS incompletos; `rclone delete` amplio. | Probar `BACKUP_GPG_RECIPIENT`, `sha256sum -c`, prefijo remoto exclusivo. | Infra |
| **H-10** | P1 | **FALTA** | Supervisor corre `chatbotfastapi` como `root`; el instalador propone `www`. | Migrar a `www`, revisar permisos de `storage/midi.db`, documentar gestor elegido. | Infra |
| **H-11** | P2 | **FALTA** | Sin CI ni smoke test contra PHP/proveedor. | Pipeline mínimo con `pytest` y `/orientar` en staging. | IA + QA |
| **H-14** | P2 | **FALTA** | Sin línea base de precisión/latencia. | Documentar latencia por etapa, precisión y comparación antes/después. | IA + QA |
| **H-15** | P2 | **VERIFICAR** | Matriz de auditoría iniciada, no cerrada. | Completar hallazgo → acción → evidencia y firmar cierre. | Seguridad |
| **AI-TOOL** | P1 | **FALTA** | Solo hay un evento por turno, no traza por herramienta. | Registrar cada llamada a `mis_datos()`, catálogo, controles y patologías. | IA |
| **AI-ROL** | P1 | **PARCIAL** | FastAPI devuelve borrador de paciente sin validar rol; PHP guarda con sesión/CSRF. | Rol no autorizado no puede generar/confirmar borrador; validar en ambos lados. | IA + Backend |
| **AI-PAC** | P1 | **FALTA** | `ControllerApi` valida “personal del centro”, no que el paciente sea del doctor. | Doctor no obtiene controles/patologías de paciente ajeno. | Backend + IA |
| **AI-VAL** | P1 | **FALTA/VERIFICAR** | CEMJR eliminó `Validaciones`; AI-T4 sigue describiendo la cola en PHP. | Restaurar UI o retirar referencia y definir revisión del superusuario. | IA + Frontend |
| **AI-CTX** | P2 | **VERIFICAR** | `context/php/ControllerChat.php` no envía `peticion_id`; el EGM dice que sí. | Regenerar copia desde CEMJR y comparar payload. | IA |

---

## 12. Supuestamente hecho → verificar antes de cerrar

| Ítem | Por qué no se puede cerrar todavía | Verificación concreta |
|---|---|---|
| **Cédula 6–8** | El código sigue en 7–8 y la prueba falla. | Aplicar DEC-01; `factura_validacion_test` y `correcciones_validacion_test` verdes; probar 5/6/7/8/9. |
| **Teléfono alineado** | Backend y modales principales sí; Citas sigue con regla genérica que acepta 212. | Aplicar DEC-02; probar `0212` y `0412` desde Citas. |
| **DEF-05 stock** | Reserva transaccional, pero solo un lote. | Probar stock repartido entre dos lotes; debe consumir ambos o rechazar con mensaje funcional. |
| **DEF-06 lotes vencidos** | El módulo filtra, pero `DescontarLotes` fue revertido. | Probar lote vencido/inactivo en reserva y descuento; no debe consumirse. |
| **DEF-07 control asociado** | No implementado; sigue tomando el último control del paciente. | Paciente con varios controles: la hospitalización debe usar el control correcto. |
| **OBS-11 respuesta** | `guardarH` sigue devolviendo `$_POST`. | Éxito debe devolver datos seguros, no el POST completo. |
| **OBS-01 total factura** | Acepta `1` y `1.00`, pero faltan casos completos. | Ejecutar batería positiva/negativa completa y adjuntar resultados. |
| **OBS-02 lote vencido factura** | Filtros en código, sin prueba funcional. | Probar disponibilidad y mensaje con lote vencido. |
| **OBS-05 paciente sin cita** | No hay distinción de mensajes. | Paciente inexistente vs existente sin cita: mensajes distintos. |
| **OBS-06 longitud historial** | Sin alinear frontend/backend. | Mismos límites en ambas capas; probar borde. |
| **OBS-07 actualización sin cambios** | Sin distinguir “sin cambios” de “no existe”. | Probar registro existente sin cambios, inexistente y con cambios. |
| **OBS-13 registro huérfano** | No se tocó; requiere decisión y respaldo. | Revisar registro, conciliar con historia/bitácora y documentar decisión. |
| **DEF-03 total hospitalización** | Recalcula en servidor, pero usa `tasaCambioActual()` manipulable (SEC-01). | Resolver SEC-01; luego comparar pantalla, factura y BD con tasa oficial. |
| **Backups CEMJR** | Implementación local sin commit; sin cron, copia externa ni restauración. | Ejecutar y documentar respaldo/restauración en staging. |
| **Backups MIDI** | Script/runbook sin ejecución real. | Ejecutar a las 02:00 y restaurar snapshot con checks. |

---

## 13. Comandos de verificación

### 13.1. Pruebas PHP sin base de datos

```bash
php tests/factura_validacion_test.php
php tests/correcciones_validacion_test.php
php tests/conversion_factura_test.php
php tests/factura_calculo_test.php
php tests/tasa_cambio_test.php
```

### 13.2. Suite del proyecto

```bash
# Linux / Git Bash
bash tests/run.sh

# Windows
vendor\bin\phpunit
```

> `phpunit` es de integración y requiere MySQL aislado. No ejecutar contra producción.

### 13.3. AI-T4

```bash
cd /www/wwwroot/AI-T4
python -m pytest -q
python -m compileall main.py ai config storage tools scripts
```

### 13.4. Consultas SQL de conciliación

```sql
-- Citas realizadas: BD vs API
SELECT COUNT(*) FROM cita WHERE estado = 'Realizadas';

-- Entradas: BD vs listado
SELECT COUNT(*) FROM entrada;

-- Usuario duplicado
SELECT usuario, COUNT(*) FROM segurity.usuario GROUP BY usuario HAVING COUNT(*) > 1;

-- Lotes vencidos con stock
SELECT * FROM entrada_insumo
WHERE fechaDeVencimiento <= CURDATE() AND cantidad_disponible > 0;
```

### 13.5. VPS

```bash
# Usuario y privilegios
SELECT user, host FROM mysql.user;
SHOW GRANTS FOR 'cemjr_app'@'localhost';

# TLS de MariaDB
SHOW VARIABLES LIKE 'have_ssl';
SHOW VARIABLES LIKE 'require_secure_transport';

# Backups
ls -lh /ruta/backups
tail -n 50 /ruta/backups/backup.log
```

---

## 14. Riesgos y dependencias

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Suite en rojo por cédula 6–8 | Bloquea cierre y confunde a QA | Aplicar DEC-01 antes de cualquier otra prueba de facturación |
| `tasaCambioActual()` depende de sesión | El total “autoritativo” usa una tasa manipulable | Resolver SEC-01 antes de declarar integridad financiera |
| Migración 005 eliminada | No hay cambio de esquema para lotes | Documentar que no se aplica; si se requiere, crear migración nueva idempotente |
| VPS sin evidencia de backups/restauración | No se puede afirmar continuidad | Ejecutar simulacro y adjuntar log |
| AI-T4 sin identidad firmada | Riesgo de suplantación en cola/auditoría | H-03/H-04 antes de exponer la cola |
| Módulo `Validaciones` eliminado | AI-T4 no tiene UI de revisión | Decidir restaurar UI o retirar la funcionalidad |
| Cambios locales de backup sin commit | Se pueden perder | Commit y PR antes de desplegar |

---

## 15. Anexo: mapeo de códigos

Los códigos del documento del compañero y los de `ITEM.docx` **no son equivalentes**. Para evitar confusiones:

| Código en `Correcciones hechas.md` | Equivalente / relación |
|---|---|
| **DEF-01** — Pacientes, teléfono | Nuestro **DEF-P03** |
| **DEF-02** — Facturación, cédula | Nuestro **OBS-06** de facturación (Capítulo V), no `DEF-P02` de pacientes |
| **DEF-03** — Hospitalización, total/moneda | No está en `ITEM.docx`; es del Capítulo V |
| **DEF-04** — Hospitalización, doctores inactivos | No está en `ITEM.docx` |
| **DEF-05/06** — Hospitalización, stock/lotes | Relacionado con **INV-10** |
| **DEF-07** — Hospitalización, control asociado | No está en `ITEM.docx` |
| **OBS-08** — Hospitalización, CSRF | No está en `ITEM.docx` |
| **OBS-09** — Hospitalización, montos | No está en `ITEM.docx` |
| **OBS-11** — Hospitalización, respuesta | No está en `ITEM.docx` |
| **OBS-07** — Facturación, descuento de lote | Relacionado con facturación/inventario, no con `INV-07` |
| **OBS-01/02/03/05/06/08/09** — Facturación | Capítulo V; no confundir con `DEF-C*`, `CM-*` ni `INV-*` |

---

## 16. Tablero de seguimiento

Usar esta tabla para la reunión de equipo. Actualizar `Estado` y `Evidencia` al cerrar cada fila.

| Fase | Total | Cerrados | En curso | Pendientes | Bloqueados |
|---|---:|---:|---:|---:|---:|
| 0 — Decisiones/fugas | 3 | 0 | 0 | 3 | 0 |
| 1 — Citas | 11 | 0 | 0 | 11 | 0 |
| 2 — Control | 15 | 0 | 0 | 15 | 0 |
| 3 — Inventario | 10 | 0 | 0 | 10 | 0 |
| 4 — API móvil | 11 | 0 | 0 | 11 | 0 |
| 5 — VPS | 7 | 0 | 0 | 7 | 0 |
| 6 — AI-T4 | 13 | 0 | 0 | 13 | 0 |
| **Total** | **70** | **0** | **0** | **70** | **0** |

> Los conteos incluyen ítems parciales y de verificación. Ajustar al cerrar cada fila.

---

**Fin del plan.**  
Cualquier cambio de alcance (por ejemplo, aplicar cédula 6–8 también a pacientes) debe registrarse aquí antes de implementarlo.
